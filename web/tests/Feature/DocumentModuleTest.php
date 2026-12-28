<?php

namespace Tests\Feature;

use App\Models\InternshipLetter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_document_taxonomy_ui_dropdown_reusable_static_modals_and_github_tag_picker(): void
    {
        // Kategori tidak memakai garis miring "/" dan tidak memuat PENILAIAN_PRODI
        $this->assertArrayNotHasKey('PENILAIAN_PRODI', InternshipLetter::TYPES);
        $this->assertSame([
            'PENGAJUAN' => 'Surat Pengantar Magang',
            'PENERIMAAN' => 'Surat Penerimaan Magang',
            'SURAT_PERINTAH' => 'Surat Perintah Magang',
            'SELESAI' => 'Surat Keterangan Selesai',
            'CV_RESUME' => 'Curriculum Vitae',
            'LAINNYA' => 'Dokumen Lainnya',
        ], InternshipLetter::TYPES);

        foreach (InternshipLetter::TYPES as $label) {
            $this->assertStringNotContainsString('/', $label);
        }

        $superAdmin = $this->u('andi.pratama@bps.go.id');

        // Menu Dokumen: dropdown kategori, tampilan List & Grid minimalis, modal static backdrop, dan GitHub-style tag picker
        $this->actingAs($superAdmin)
            ->get('/dashboard?tab=archives')
            ->assertOk()
            ->assertSee('Dokumen')
            ->assertSee('Tambahkan Dokumen')
            ->assertSee('<select id="archiveTypeFilter"', false)
            ->assertSee('Semua Kategori (')
            ->assertSee('Surat Pengantar Magang')
            ->assertSee('Surat Perintah Magang')
            ->assertSee('Curriculum Vitae')
            ->assertSee('id="letterCvHint"', false)
            ->assertSee('id="archivesGridView" class="db-doc-grid"', false)
            ->assertSee('id="modalAddLetter"', false)
            ->assertSee('data-static-modal="true"', false)
            ->assertSee('class="db-modal__close"', false)
            ->assertSee('id="docInternTagPicker"', false)
            ->assertDontSee('id="letterInternList"', false);

        // Modal Daftarkan Peserta dan Tambah Pembimbing menggunakan komponen reusable static backdrop
        $this->actingAs($superAdmin)
            ->get('/dashboard?tab=interns')
            ->assertOk()
            ->assertSee('id="modalAddIntern"', false)
            ->assertSee('data-static-modal="true"', false);

        $this->actingAs($superAdmin)
            ->get('/dashboard?tab=mentors')
            ->assertOk()
            ->assertSee('id="modalAddMentor"', false)
            ->assertSee('data-static-modal="true"', false);
    }

    public function test_document_rbac_for_admin_super_admin_mentor_intern_and_kepala_bps(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id'); // pure mentor, membimbing Nadia
        $mentorHendra = $this->u('hendra.wijaya@bps.go.id'); // pure mentor, membimbing Salsabila
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id');
        $salsabila = $this->u('salsabila@uniska-bjm.ac.id');
        $alumni = $this->u('rizky.pratama@poliban.ac.id');

        // 1. Kepala BPS murni read-only
        $this->actingAs($kepala)->post(route('dashboard.letters.store'), [
            'title' => 'Coba Unggah Kepala',
            'type' => 'LAINNYA',
            'pdf_file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        // 2. Super Admin (Admin Prakom TI) dapat mengunggah CV tanpa nomor surat & otomatis sinkron ke profil peserta
        $this->actingAs($superAdmin)->post(route('dashboard.letters.store'), [
            'title' => 'CV Nadia Terbaru',
            'type' => 'CV_RESUME',
            'intern_ids' => [$nadia->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('cv-nadia.pdf', 15, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $cvDoc = InternshipLetter::where('title', 'CV Nadia Terbaru')->firstOrFail();
        $this->assertNull($cvDoc->letter_number);
        $this->assertSame($superAdmin->id, $cvDoc->uploaded_by);
        $this->assertSame($nadia->internProfile->institution_id, $cvDoc->institution_id);
        $this->assertSame($cvDoc->file_path, $nadia->internProfile->fresh()->cv_file_path);

        // Peserta TIDAK boleh mengedit atau menghapus dokumen yang diunggah oleh Super Admin / Admin
        $this->actingAs($nadia)->patch(route('dashboard.letters.update', $cvDoc), [
            'title' => 'Diubah Peserta',
            'type' => 'CV_RESUME',
        ])->assertForbidden();
        $this->actingAs($nadia)->delete(route('dashboard.letters.destroy', $cvDoc))->assertForbidden();

        // 3. Pembimbing (pure mentor Rina) dapat mengunggah, mengedit, dan menghapus dokumen untuk peserta bimbingan aktifnya (Nadia)
        $this->actingAs($mentorRina)->post(route('dashboard.letters.store'), [
            'title' => 'Surat Perintah Magang Nadia',
            'letter_number' => 'SP-01/PRODI/2026',
            'type' => 'SURAT_PERINTAH',
            'intern_ids' => [$nadia->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('sp.pdf', 12, 'application/pdf'),
            'redirect_to' => 'intern-detail',
            'redirect_intern_id' => $nadia->internProfile->id,
        ])->assertRedirect(route('dashboard.interns.show', ['intern' => $nadia->internProfile->id, 'section' => 'profile']));

        $mentorDoc = InternshipLetter::where('letter_number', 'SP-01/PRODI/2026')->firstOrFail();
        $this->assertSame($mentorRina->id, $mentorDoc->uploaded_by);

        // Pembimbing dapat mengedit dokumen yang diunggahnya sendiri
        $this->actingAs($mentorRina)->patch(route('dashboard.letters.update', $mentorDoc), [
            'title' => 'Surat Perintah Magang Nadia (Revisi)',
            'letter_number' => 'SP-01/PRODI/2026',
            'type' => 'SURAT_PERINTAH',
            'intern_ids' => [$nadia->internProfile->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Surat Perintah Magang Nadia (Revisi)', $mentorDoc->fresh()->title);

        // Pembimbing LAIN (Hendra) tidak boleh mengedit/menghapus dokumen milik peserta bimbingan Rina
        $this->actingAs($mentorHendra)->patch(route('dashboard.letters.update', $mentorDoc), [
            'title' => 'Bajak',
            'type' => 'SURAT_PERINTAH',
            'intern_ids' => [$salsabila->internProfile->id],
        ])->assertForbidden();
        $this->actingAs($mentorHendra)->delete(route('dashboard.letters.destroy', $mentorDoc))->assertForbidden();

        // Pembimbing tidak boleh mengunggah untuk peserta bimbingan mentor lain atau alumni
        $this->actingAs($mentorRina)->post(route('dashboard.letters.store'), [
            'title' => 'Dokumen Lintas Mentor',
            'type' => 'LAINNYA',
            'intern_ids' => [$salsabila->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        $this->actingAs($mentorRina)->post(route('dashboard.letters.store'), [
            'title' => 'Dokumen Alumni',
            'type' => 'LAINNYA',
            'intern_ids' => [$alumni->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        // Pembimbing tidak boleh mengunggah surat resmi terbitan BPS (PENERIMAAN / SELESAI)
        $this->actingAs($mentorRina)->post(route('dashboard.letters.store'), [
            'title' => 'Surat Selesai Ilegal',
            'type' => 'SELESAI',
            'intern_ids' => [$nadia->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('selesai.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        // Admin Administrasi menerbitkan Surat Keterangan Selesai -> Pembimbing & Peserta tidak boleh mengubah/menghapusnya
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'title' => 'Surat Keterangan Selesai Nadia',
            'letter_number' => 'B-SELESAI-01/BPS/2026',
            'type' => 'SELESAI',
            'intern_ids' => [$nadia->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('sks.pdf', 12, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $officialDoc = InternshipLetter::where('letter_number', 'B-SELESAI-01/BPS/2026')->firstOrFail();

        $this->actingAs($mentorRina)->delete(route('dashboard.letters.destroy', $officialDoc))->assertForbidden();
        $this->actingAs($nadia)->delete(route('dashboard.letters.destroy', $officialDoc))->assertForbidden();

        // 4. Peserta aktif boleh mengunggah, mengedit, dan menghapus dokumen non-resmi miliknya sendiri
        $this->actingAs($nadia)->post(route('dashboard.letters.store'), [
            'title' => 'Surat Penerimaan Palsu',
            'type' => 'PENERIMAAN',
            'pdf_file' => UploadedFile::fake()->create('palsu.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        $this->actingAs($nadia)->post(route('dashboard.letters.store'), [
            'title' => 'Surat Perintah Prodi Nadia',
            'type' => 'SURAT_PERINTAH',
            'pdf_file' => UploadedFile::fake()->create('prodi.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $internOwnDoc = InternshipLetter::where('title', 'Surat Perintah Prodi Nadia')->firstOrFail();
        $this->assertSame($nadia->id, $internOwnDoc->uploaded_by);
        $this->assertSame([$nadia->internProfile->id], $internOwnDoc->interns->pluck('id')->all());

        // Dokumen yang diunggah muncul di halaman Detail Peserta
        $this->actingAs($mentorRina)
            ->get(route('dashboard.interns.show', $nadia->internProfile))
            ->assertOk()
            ->assertSee('Dokumen Peserta')
            ->assertSee('Tambah Dokumen')
            ->assertSee('Surat Perintah Prodi Nadia')
            ->assertSee('CV Nadia Terbaru');

        // Peserta bisa mengedit & menghapus dokumen yang diunggahnya sendiri
        $this->actingAs($nadia)->patch(route('dashboard.letters.update', $internOwnDoc), [
            'title' => 'Surat Perintah Prodi Nadia (Final)',
            'type' => 'SURAT_PERINTAH',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Surat Perintah Prodi Nadia (Final)', $internOwnDoc->fresh()->title);

        $this->actingAs($nadia)->delete(route('dashboard.letters.destroy', $internOwnDoc))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('internship_letters', ['id' => $internOwnDoc->id]);

        // Pembimbing dapat menghapus dokumen yang diunggahnya sendiri
        $this->actingAs($mentorRina)->delete(route('dashboard.letters.destroy', $mentorDoc))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('internship_letters', ['id' => $mentorDoc->id]);
    }

    public function test_cv_uploaded_in_biodata_syncs_as_single_source_of_truth_in_documents(): void
    {
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $intern = $kaspul->internProfile;

        $this->actingAs($kaspul)->patch(route('dashboard.interns.metadata', $intern), [
            'cv_file' => UploadedFile::fake()->create('cv-baru.pdf', 18, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $intern->refresh();
        $this->assertNotNull($intern->cv_file_path);

        $cvDocs = $intern->letters()->where('type', 'CV_RESUME')->get();
        $this->assertCount(1, $cvDocs);
        $this->assertSame($intern->cv_file_path, $cvDocs->first()->file_path);

        // Mengganti CV lagi memperbarui dokumen CV yang sama (tidak duplikat)
        $this->actingAs($kaspul)->patch(route('dashboard.interns.metadata', $intern), [
            'cv_file' => UploadedFile::fake()->create('cv-v2.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $intern->refresh();
        $cvDocsAfter = $intern->letters()->where('type', 'CV_RESUME')->get();
        $this->assertCount(1, $cvDocsAfter);
        $this->assertSame($intern->cv_file_path, $cvDocsAfter->first()->file_path);
    }

    public function test_grid_view_uses_local_pdfjs_thumbnails_and_extracts_drive_thumbnails(): void
    {
        // Aset PDF.js lokal (.js agar MIME type selalu application/javascript di semua server)
        $this->assertFileExists(public_path('js/pdfjs/pdf.min.js'));
        $this->assertFileExists(public_path('js/pdfjs/pdf.worker.min.js'));

        // Ekstraksi ID & URL thumbnail Google Drive untuk berbagai format tautan sah
        $this->assertSame(
            '1AbCdEfGhIjKlMnOpQrStUvWxYz',
            InternshipLetter::extractDriveFileId('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/view?usp=sharing')
        );
        $this->assertSame(
            '1DocsIdExample12345',
            InternshipLetter::extractDriveFileId('https://docs.google.com/document/d/1DocsIdExample12345/edit')
        );
        $this->assertSame(
            '1QueryParamId987654',
            InternshipLetter::extractDriveFileId('https://drive.google.com/open?id=1QueryParamId987654')
        );
        $this->assertNull(InternshipLetter::extractDriveFileId('https://evil.example.com/file/d/1AbCdEfGhIjKlMn/view'));

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $this->actingAs($superAdmin)
            ->get('/dashboard?tab=archives')
            ->assertOk()
            ->assertSee('data-pdf-thumb-url=', false)
            ->assertSee('db-doc-thumb-sheet', false)
            ->assertSee('db-doc-thumb-skeleton', false)
            ->assertSee('pdf.min.js', false)
            ->assertSee('pdf.worker.min.js', false);
    }
}

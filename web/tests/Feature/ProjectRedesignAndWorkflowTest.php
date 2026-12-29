<?php

namespace Tests\Feature;

use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\ProjectMilestone;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectRedesignAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_team_and_solo_projects_with_categories_roles_links_and_discussion_notes_without_approval_status(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');
        $mentorAndi = $this->u('andi.pratama@bps.go.id');
        $otherMentor = $this->u('dewi.kartika@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // Peserta jalur MAGANGHUB_KEMNAKER tetap bebas mendokumentasikan proyek sukarela (individu maupun tim)
        $nadiaProfile = InternProfile::where('admission_track', 'MAGANGHUB_KEMNAKER')->firstOrFail();
        $nadia = $nadiaProfile->user;
        $nadiaProfile->update([
            'admission_track' => 'MAGANGHUB_KEMNAKER',
            'has_project' => false,
            'status' => 'ACTIVE',
            'start_date' => today()->subDays(10),
            'end_date' => today()->addMonths(2),
            'mentor_id' => $mentorBudi->mentorProfile->id,
            'submitted_at' => now(),
        ]);

        // Pastikan Kaspul juga aktif hari ini agar bisa diajak sebagai rekan tim
        $kaspul->internProfile->update([
            'status' => 'ACTIVE',
            'start_date' => today()->subDays(15),
            'end_date' => today()->addMonths(2),
        ]);

        // 1. Halaman daftar proyek tampil bersih tanpa status approval (Menunggu Review / Perlu Revisi / Disetujui)
        $this->actingAs($nadia)
            ->get('/dashboard?tab=projects')
            ->assertOk()
            ->assertSee('Proyek Akhir')
            ->assertSee(route('dashboard.projects.create'), false)
            ->assertDontSee('Menunggu Review')
            ->assertDontSee('Kewajiban &amp; Kepatuhan Proyek', false)
            ->assertDontSee('modalProjectDetail', false);

        $this->actingAs($nadia)
            ->get(route('dashboard.projects.create'))
            ->assertOk()
            ->assertSee('Tambah Proyek Baru')
            ->assertSee('Kategori Proyek')
            ->assertSee('Tim &amp; Peran', false);

        // 2. Proyek tanpa minimal 1 tautan tetap ditolak
        $this->actingAs($nadia)
            ->post(route('dashboard.projects.store'), [
                'title' => 'Volunteer Automation Script',
                'category' => 'OTOMASI_SCRIPT',
                'description' => 'Script bantu rekap data survei untuk tim BPS.',
                'links' => [],
            ])
            ->assertSessionHasErrors('links');

        // 3. Submit proyek TIM lintas-pembimbing (Nadia = Data Analyst, Kaspul = Backend) + 3 tautan + User Guide PDF
        $storeRes = $this->actingAs($nadia)
            ->post(route('dashboard.projects.store'), [
                'title' => 'Automasi Rekap Survei Sosial BPS',
                'category' => 'OTOMASI_SCRIPT',
                'description' => 'Otomasi rekapitulasi survei harian dalam bentuk skrip Python untuk tim pengolahan.',
                'tech_stack_raw' => 'Python, Pandas, Excel',
                'members' => [
                    ['intern_id' => $nadiaProfile->id, 'role_name' => 'Data Analyst'],
                    ['intern_id' => $kaspul->internProfile->id, 'role_name' => 'Backend Engineer'],
                ],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/volunteer-script'],
                    ['label' => 'Demo YouTube', 'url' => 'https://youtube.com/watch?v=demo123'],
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/file/d/guide123/view'],
                ],
                'document_file' => UploadedFile::fake()->create('User-Guide-Script.pdf', 120, 'application/pdf'),
            ]);

        $project = InternProject::where('title', 'Automasi Rekap Survei Sosial BPS')->firstOrFail();
        $storeRes->assertRedirect(route('dashboard.projects.show', $project));
        $this->assertSame('OTOMASI_SCRIPT', $project->category);
        $this->assertCount(3, $project->resolvedLinks());
        $this->assertSame('User-Guide-Script.pdf', $project->document_name);
        $this->assertTrue($project->isTeam());
        $this->assertCount(2, $project->resolvedMembers());

        // 4. Halaman Detail & PDF terbuka untuk kedua anggota tim, pembimbing masing-masing (lintas pembimbing!), Admin, dan Kepala BPS; ditolak untuk mentor tak terkait
        foreach ([$nadia, $kaspul, $mentorBudi, $mentorAndi, $admin, $kepala] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('dashboard.projects.show', $project))
                ->assertOk()
                ->assertSee('Automasi Rekap Survei Sosial BPS')
                ->assertSee('Otomasi &amp; Script', false)
                ->assertSee('Data Analyst')
                ->assertSee('Backend Engineer')
                ->assertSee('User-Guide-Script.pdf')
                ->assertSee('Catatan Diskusi &amp; Progres', false)
                ->assertDontSee('Peninjauan Pembimbing')
                ->assertDontSee('Setujui Proyek');

            $this->actingAs($viewer)
                ->get(route('dashboard.archives.preview', ['type' => 'project', 'id' => $project->id]))
                ->assertOk();
        }

        $this->actingAs($otherMentor)
            ->get(route('dashboard.projects.show', $project))
            ->assertForbidden();

        // 5. Rekan tim (Kaspul) melihat proyek ini di daftar proyek & di profil Detail Peserta-nya, boleh edit, tapi TIDAK boleh menghapus proyek tim
        $this->actingAs($kaspul)
            ->get('/dashboard?tab=projects')
            ->assertOk()
            ->assertSee('Automasi Rekap Survei Sosial BPS');

        $this->actingAs($admin)
            ->get(route('dashboard.interns.show', ['intern' => $kaspul->internProfile, 'section' => 'projects']))
            ->assertOk()
            ->assertSee('Automasi Rekap Survei Sosial BPS')
            ->assertSee('Backend Engineer');

        $this->actingAs($kaspul)
            ->patch(route('dashboard.projects.update', $project), [
                'title' => 'Automasi Rekap Survei Sosial BPS v2',
                'category' => 'DASHBOARD_BI',
                'description' => 'Versi terbaru dengan ringkasan grafik interaktif.',
                'tech_stack_raw' => 'Python, Pandas, OpenPyXL',
                'members' => [
                    ['intern_id' => $nadiaProfile->id, 'role_name' => 'Data Analyst'],
                    ['intern_id' => $kaspul->internProfile->id, 'role_name' => 'Backend & Visualisasi'],
                ],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/volunteer-script'],
                    ['label' => 'Demo YouTube', 'url' => 'https://youtube.com/watch?v=final999'],
                ],
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));
        $this->assertSame('DASHBOARD_BI', $project->fresh()->category);

        // Non-lead teammate tidak boleh menghapus proyek tim
        $this->actingAs($kaspul)
            ->delete(route('dashboard.projects.destroy', $project))
            ->assertForbidden();

        // 6. Catatan Diskusi & Progres + Author-Ownership Guard (semua pihak berwenang boleh menulis, tetapi edit/hapus hanya penulis sendiri atau Admin/Super Admin)
        $this->actingAs($nadia)
            ->post(route('dashboard.projects.milestones.store', $project), [
                'title' => 'Diskusi format kolom Excel bersama pembimbing',
                'description' => 'Disepakati kolom kecamatan mengikuti kode 3 digit BPS.',
                'note_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));

        $nadiaNote = ProjectMilestone::where('project_id', $project->id)->firstOrFail();

        // Pembimbing tidak boleh mengubah/menghapus catatan yang ditulis peserta, tetapi boleh menulis & mengubah catatannya sendiri
        $this->actingAs($mentorBudi)
            ->patch(route('dashboard.projects.milestones.update', [$project, $nadiaNote]), [
                'title' => 'Coba ubah catatan peserta',
            ])
            ->assertForbidden();
        $this->actingAs($mentorBudi)
            ->delete(route('dashboard.projects.milestones.destroy', [$project, $nadiaNote]))
            ->assertForbidden();

        $this->actingAs($mentorBudi)
            ->post(route('dashboard.projects.milestones.store', $project), [
                'title' => 'Arahan pembimbing: validasi kode kecamatan 3 digit',
                'description' => 'Tambahkan sheet rekap otomatis per bulan.',
                'note_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));

        $mentorNote = ProjectMilestone::where('project_id', $project->id)
            ->where('created_by', $mentorBudi->id)
            ->firstOrFail();

        // Peserta tidak boleh mengubah/menghapus catatan resmi yang ditulis pembimbing
        $this->actingAs($nadia)
            ->patch(route('dashboard.projects.milestones.update', [$project, $mentorNote]), [
                'title' => 'Coba ubah catatan mentor',
            ])
            ->assertForbidden();
        $this->actingAs($nadia)
            ->delete(route('dashboard.projects.milestones.destroy', [$project, $mentorNote]))
            ->assertForbidden();

        // Penulis catatan sendiri (mentorBudi) & Admin boleh mengedit catatan tersebut
        $this->actingAs($mentorBudi)
            ->patch(route('dashboard.projects.milestones.update', [$project, $mentorNote]), [
                'title' => 'Arahan pembimbing: validasi kode kecamatan & sheet rekap',
                'description' => 'Tambahkan sheet rekap otomatis per bulan.',
                'note_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));
        $this->assertSame('Arahan pembimbing: validasi kode kecamatan & sheet rekap', $mentorNote->fresh()->title);

        $this->actingAs($admin)
            ->patch(route('dashboard.projects.milestones.update', [$project, $nadiaNote]), [
                'title' => 'Diskusi format kolom Excel & validasi kode kecamatan',
                'note_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));
        $this->assertSame('Diskusi format kolom Excel & validasi kode kecamatan', $nadiaNote->fresh()->title);

        // 7. Filter dropdown kategori & filter tim di daftar proyek berfungsi akurat;
        //    toggle segmen Semua/Tim/Individu TIDAK memunculkan tombol Reset, sedangkan dropdown Kategori/Divisi memunculkan Reset yang mempertahankan filter_team
        $this->actingAs($admin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get('/dashboard?tab=projects&filter_team=team')
            ->assertOk()
            ->assertDontSee('Hapus filter kategori dan divisi');

        $this->actingAs($admin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get('/dashboard?tab=projects&filter_category=DASHBOARD_BI&filter_team=team')
            ->assertOk()
            ->assertSee('id="projectCategoryFilter"', false)
            ->assertSee('Hapus filter kategori dan divisi')
            ->assertSee('filter_team=team', false)
            ->assertDontSee('db-proj-cat-pill', false)
            ->assertSee('class="db-row-link"', false)
            ->assertSee('Automasi Rekap Survei Sosial BPS v2')
            ->assertDontSee('Hapus Proyek');

        $this->actingAs($admin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get('/dashboard?tab=projects&filter_category=DESAIN_INFOGRAFIS')
            ->assertOk()
            ->assertDontSee('Automasi Rekap Survei Sosial BPS v2');

        // 8. Adaptasi hapus aman PRISMA (menu aksi tenang + modal verifikasi judul, tanpa box Zona Berbahaya ala GitHub)
        $this->actingAs($kaspul)
            ->get(route('dashboard.projects.show', $project))
            ->assertOk()
            ->assertDontSee('id="modalDeleteProject"', false)
            ->assertDontSee('Zona Berbahaya');

        $this->actingAs($nadia)
            ->get(route('dashboard.projects.show', $project))
            ->assertOk()
            ->assertDontSee('Zona Berbahaya')
            ->assertSee('Hapus Proyek')
            ->assertSee('id="modalDeleteProject"', false);

        // Hapus tanpa konfirmasi judul atau judul salah ditolak
        $this->actingAs($nadia)
            ->delete(route('dashboard.projects.destroy', $project), [
                'confirm_title' => 'Judul Salah',
            ])
            ->assertSessionHasErrors('confirm_title');
        $this->assertDatabaseHas('intern_projects', ['id' => $project->id]);

        // Hapus dengan judul yang diketik persis berhasil
        $this->actingAs($nadia)
            ->delete(route('dashboard.projects.destroy', $project), [
                'confirm_title' => $project->fresh()->title,
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'projects']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('intern_projects', ['id' => $project->id]);
    }

    public function test_all_five_roles_project_workflows_rbac_unified_form_and_clean_detail(): void
    {
        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');
        $otherMentor = $this->u('dewi.kartika@bps.go.id');
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $alumniRizky = $this->u('rizky.pratama@poliban.ac.id');

        // Pastikan Nadia (dibimbing Budi) dan Kaspul (dibimbing Andi) sama-sama aktif, plus foto privat untuk uji avatar tim lintas pembimbing
        Storage::disk('local')->put('private/photos/kaspul-test.jpg', 'fake-image-bytes');
        $nadia->internProfile->update([
            'status' => 'ACTIVE',
            'start_date' => today()->subDays(15),
            'end_date' => today()->addMonths(2),
            'mentor_id' => $mentorBudi->mentorProfile->id,
            'submitted_at' => now(),
        ]);
        $kaspul->internProfile->update([
            'status' => 'ACTIVE',
            'start_date' => today()->subDays(15),
            'end_date' => today()->addMonths(2),
            'mentor_id' => $superAdmin->mentorProfile->id,
            'photo_path' => 'private/photos/kaspul-test.jpg',
            'submitted_at' => now(),
        ]);
        // Pastikan alumni Rizky terkunci (masa magang selesai) dan punya proyek sendiri untuk uji baca-saja
        $alumniRizky->internProfile->update([
            'status' => 'COMPLETED',
            'start_date' => today()->subMonths(4),
            'end_date' => today()->subDays(10),
        ]);
        $alumniProject = InternProject::create([
            'intern_id' => $alumniRizky->internProfile->id,
            'title' => 'Arsip Proyek Alumni KSA',
            'category' => 'OTOMASI_SCRIPT',
            'description' => 'Proyek selesai milik alumni.',
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/alumni-ksa']],
            'status' => 'PUBLISHED',
        ]);
        $alumniProject->members()->sync([
            $alumniRizky->internProfile->id => ['role_name' => 'Developer', 'is_lead' => true, 'sort_order' => 1],
        ]);

        // Buat proyek tim lintas pembimbing (Nadia lead [mentor Budi] + Kaspul teammate [mentor Andi])
        $teamProject = InternProject::create([
            'intern_id' => $nadia->internProfile->id,
            'title' => 'Portal Kolaborasi Lintas Divisi 2026',
            'category' => 'APLIKASI_WEB',
            'description' => 'Proyek tim lintas pembimbing untuk uji 5 peran.',
            'tech_stack' => ['Laravel', 'PostgreSQL'],
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/portal-lintas']],
            'document_path' => 'private/pdfs/uji-lintas.pdf',
            'document_name' => 'Panduan-Lintas.pdf',
            'status' => 'PUBLISHED',
        ]);
        Storage::disk('local')->put('private/pdfs/uji-lintas.pdf', '%PDF-1.4 dummy');
        $teamProject->members()->sync([
            $nadia->internProfile->id => ['role_name' => 'Project Lead', 'is_lead' => true, 'sort_order' => 1],
            $kaspul->internProfile->id => ['role_name' => 'Backend Engineer', 'is_lead' => false, 'sort_order' => 2],
        ]);

        // --- ROLE 1 & 2: SUPER_ADMIN & ADMIN ---
        foreach ([$superAdmin, $admin] as $manager) {
            $this->actingAs($manager)
                ->get('/dashboard?tab=projects')
                ->assertOk()
                ->assertSee('Tambah Proyek')
                ->assertSee('id="projectCategoryFilter"', false)
                ->assertSee('id="projectDivisionFilter"', false)
                ->assertSee($teamProject->title);

            // Form Edit 2-Column Modular Workspace (Spatial Parity dengan Detail Proyek): kategori + ikon preview, tag input, searchable member picker, custom role combobox, drag reorder, format "sebagai", indikator Koordinator, bottom bar statis
            $this->actingAs($manager)
                ->get(route('dashboard.projects.edit', $teamProject))
                ->assertOk()
                ->assertSee('Edit Proyek')
                ->assertSee('id="projFormCategory"', false)
                ->assertSee('db-proj-editor-grid', false)
                ->assertSee('id="projTechBox"', false)
                ->assertSee('id="projectBottomActionBar"', false)
                ->assertSee('data-member-picker', false)
                ->assertSee('data-role-combo', false)
                ->assertSee('data-member-drag-handle', false)
                ->assertSee('sebagai')
                ->assertSee('Koordinator')
                ->assertSee('Jadikan Koordinator')
                ->assertDontSee('projectStickySaveBar', false)
                ->assertDontSee('db-proj-rail-row', false)
                ->assertDontSee('db-proj-cat-grid', false)
                ->assertDontSee('db-proj-studio-grid', false);

            // Detail bersih (partial tab tanpa command palette): nama di atas & peran di baris bawah, tidak ada badge "Tim · 2 orang", tidak ada divisi/universitas, tidak ada box Zona Berbahaya
            $this->actingAs($manager)
                ->withHeader('X-Prisma-Partial', '1')
                ->get(route('dashboard.projects.show', $teamProject))
                ->assertOk()
                ->assertSee('Edit Proyek')
                ->assertSee('id="modalDeleteProject"', false)
                ->assertSee('Tulis Catatan')
                ->assertSee('db-proj-member-row__role', false)
                ->assertSee('Project Lead')
                ->assertSee('Backend Engineer')
                ->assertDontSee('db-proj-member-row__as', false)
                ->assertDontSee('Tim · 2 orang')
                ->assertDontSee('Universitas Lambung Mangkurat')
                ->assertDontSee('Statistik Produksi')
                ->assertDontSee('Zona Berbahaya');
        }

        // Dual-hat mentor (Super Admin) menjaga konteks scope=mine pada link detail & tombol kembali
        $this->actingAs($superAdmin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get(route('dashboard.projects.show', ['project' => $teamProject, 'scope' => 'mine']))
            ->assertOk()
            ->assertSee('scope=mine', false);

        // Tab Proyek Akhir di Detail Peserta selaras (format natural "sebagai", tabel klik baris penuh)
        $this->actingAs($admin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get(route('dashboard.interns.show', ['intern' => $kaspul->internProfile, 'section' => 'projects']))
            ->assertOk()
            ->assertSee('class="db-row-link"', false)
            ->assertSee('sebagai Backend Engineer');

        // --- ROLE 3: KEPALA_BPS (Murni Read-Only Oversight) ---
        $this->actingAs($kepala)
            ->get('/dashboard?tab=projects')
            ->assertOk()
            ->assertSee($teamProject->title)
            ->assertSee('id="projectDivisionFilter"', false)
            ->assertDontSee('Tambah Proyek');

        $this->actingAs($kepala)
            ->get(route('dashboard.projects.show', $teamProject))
            ->assertOk()
            ->assertSee($teamProject->title)
            ->assertDontSee('Edit Proyek')
            ->assertDontSee('id="modalDeleteProject"', false)
            ->assertDontSee('Tulis Catatan');

        $this->actingAs($kepala)->get(route('dashboard.projects.create'))->assertForbidden();
        $this->actingAs($kepala)->get(route('dashboard.projects.edit', $teamProject))->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.projects.store'), [
            'title' => 'Ditolak Kepala',
            'category' => 'LAINNYA',
            'description' => 'Read only',
            'links' => [['label' => 'Link', 'url' => 'https://bps.go.id']],
        ])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.projects.milestones.store', $teamProject), [
            'title' => 'Catatan ditolak kepala',
        ])->assertForbidden();
        $this->actingAs($kepala)->delete(route('dashboard.projects.destroy', $teamProject), [
            'confirm_title' => $teamProject->title,
        ])->assertForbidden();
        $this->actingAs($kepala)
            ->get(route('dashboard.archives.preview', ['type' => 'project', 'id' => $teamProject->id]))
            ->assertOk();

        // --- ROLE 4: MENTOR (Terbatas pada peserta bimbingan; boleh catatan diskusi, foto rekan tim lintas pembimbing aman, tanpa tautan 403 ke peserta mentor lain) ---
        $this->actingAs($mentorBudi)
            ->get('/dashboard?tab=projects')
            ->assertOk()
            ->assertSee($teamProject->title)
            ->assertDontSee('Tambah Proyek')
            ->assertDontSee('id="projectDivisionFilter"', false);

        $mentorDetailHtml = $this->actingAs($mentorBudi)
            ->get(route('dashboard.projects.show', $teamProject))
            ->assertOk()
            ->assertSee('Tulis Catatan')
            ->assertDontSee('Edit Proyek')
            ->assertDontSee('id="modalDeleteProject"', false)
            ->assertSee(route('dashboard.interns.show', $nadia->internProfile), false)
            ->assertDontSee(route('dashboard.interns.show', $kaspul->internProfile), false)
            ->getContent();
        $this->assertNotEmpty($mentorDetailHtml);

        // Mentor Budi dapat memuat avatar privat rekan tim (Kaspul) pada proyek lintas pembimbing, sementara mentor tak terkait tetap 403
        $this->actingAs($mentorBudi)
            ->get(route('dashboard.photos.show', ['type' => 'intern', 'id' => $kaspul->internProfile->id]))
            ->assertOk();
        $this->actingAs($otherMentor)
            ->get(route('dashboard.photos.show', ['type' => 'intern', 'id' => $kaspul->internProfile->id]))
            ->assertForbidden();
        $this->actingAs($otherMentor)
            ->get(route('dashboard.projects.show', $teamProject))
            ->assertForbidden();

        // Mentor tidak bisa create/edit/delete proyek, tetapi bisa menulis catatan diskusi pada bimbingan aktif
        $this->actingAs($mentorBudi)->get(route('dashboard.projects.create'))->assertForbidden();
        $this->actingAs($mentorBudi)->get(route('dashboard.projects.edit', $teamProject))->assertForbidden();
        $this->actingAs($mentorBudi)->delete(route('dashboard.projects.destroy', $teamProject), [
            'confirm_title' => $teamProject->title,
        ])->assertForbidden();
        $this->actingAs($mentorBudi)->post(route('dashboard.projects.milestones.store', $teamProject), [
            'title' => 'Arahan mentor pada proyek lintas divisi',
        ])->assertRedirect(route('dashboard.projects.show', $teamProject));

        // --- ROLE 5: INTERN (Aktif Lead, Aktif Non-Lead, dan Alumni Terkunci) ---
        // Aktif Lead (Nadia) melihat tautan ke pembimbingnya sendiri, tombol Edit & Hapus
        $this->actingAs($nadia)
            ->get(route('dashboard.projects.show', $teamProject))
            ->assertOk()
            ->assertSee('Edit Proyek')
            ->assertSee('id="modalDeleteProject"', false)
            ->assertSee(route('dashboard.mentors.show', $mentorBudi->mentorProfile), false)
            ->assertDontSee(route('dashboard.mentors.show', $superAdmin->mentorProfile), false);

        // Aktif Non-Lead (Kaspul) bisa edit & catatan, tapi tidak punya akses hapus proyek
        $this->actingAs($kaspul)
            ->get(route('dashboard.projects.show', $teamProject))
            ->assertOk()
            ->assertSee('Edit Proyek')
            ->assertDontSee('id="modalDeleteProject"', false);

        // Alumni Terkunci (Rizky) hanya baca proyek miliknya, tidak melihat tombol aksi ubah, dan ditolak pada seluruh mutasi
        $this->actingAs($alumniRizky)
            ->get('/dashboard?tab=projects')
            ->assertOk()
            ->assertSee($alumniProject->title)
            ->assertDontSee($teamProject->title)
            ->assertDontSee('Tambah Proyek');

        $this->actingAs($alumniRizky)
            ->get(route('dashboard.projects.show', $alumniProject))
            ->assertOk()
            ->assertDontSee('Edit Proyek')
            ->assertDontSee('id="modalDeleteProject"', false)
            ->assertDontSee('Tulis Catatan');

        $this->actingAs($alumniRizky)->get(route('dashboard.projects.create'))->assertForbidden();
        $this->actingAs($alumniRizky)->get(route('dashboard.projects.edit', $alumniProject))->assertForbidden();
        $this->actingAs($alumniRizky)->post(route('dashboard.projects.milestones.store', $alumniProject), [
            'title' => 'Catatan alumni ditolak',
        ])->assertForbidden();
        $this->actingAs($alumniRizky)->delete(route('dashboard.projects.destroy', $alumniProject), [
            'confirm_title' => $alumniProject->title,
        ])->assertForbidden();
    }

    public function test_manager_team_reorder_lead_transfer_and_pdf_replace_or_remove_lifecycle(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $nadia->internProfile->update([
            'status' => 'ACTIVE',
            'start_date' => today()->subDays(15),
            'end_date' => today()->addMonths(2),
            'mentor_id' => $mentorBudi->mentorProfile->id,
            'submitted_at' => now(),
        ]);
        $kaspul->internProfile->update([
            'status' => 'ACTIVE',
            'start_date' => today()->subDays(15),
            'end_date' => today()->addMonths(2),
            'mentor_id' => $superAdmin->mentorProfile->id,
            'submitted_at' => now(),
        ]);

        Storage::disk('local')->put('private/pdfs/old-guide.pdf', '%PDF-1.4 old');
        $project = InternProject::create([
            'intern_id' => $nadia->internProfile->id,
            'title' => 'Sistem Survei Lintas Tim',
            'category' => 'APLIKASI_WEB',
            'description' => 'Versi awal proyek tim.',
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/survei-tim']],
            'document_path' => 'private/pdfs/old-guide.pdf',
            'document_name' => 'Panduan-Lama.pdf',
            'status' => 'PUBLISHED',
        ]);
        $project->members()->sync([
            $nadia->internProfile->id => ['role_name' => 'Project Lead', 'is_lead' => true, 'sort_order' => 1],
            $kaspul->internProfile->id => ['role_name' => 'Backend', 'is_lead' => false, 'sort_order' => 2],
        ]);

        // 1. Admin memindahkan Kaspul ke urutan pertama (Koordinator baru) + mengganti PDF lama
        $this->actingAs($admin)
            ->patch(route('dashboard.projects.update', $project), [
                'title' => 'Sistem Survei Lintas Tim v2',
                'category' => 'APLIKASI_WEB',
                'description' => 'Koordinator dipindah ke Kaspul dan PDF diperbarui.',
                'members' => [
                    ['intern_id' => $kaspul->internProfile->id, 'role_name' => 'Project Lead'],
                    ['intern_id' => $nadia->internProfile->id, 'role_name' => 'Frontend'],
                ],
                'links' => [['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/survei-tim']],
                'document_file' => UploadedFile::fake()->create('Panduan-Baru.pdf', 80, 'application/pdf'),
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));

        $project->refresh();
        $this->assertSame($kaspul->internProfile->id, (int) $project->intern_id);
        $orderedIds = $project->members()->pluck('intern_profiles.id')->all();
        $this->assertSame([$kaspul->internProfile->id, $nadia->internProfile->id], $orderedIds);
        $this->assertSame('Panduan-Baru.pdf', $project->document_name);
        Storage::disk('local')->assertMissing('private/pdfs/old-guide.pdf');
        Storage::disk('local')->assertExists($project->document_path);

        // Activity log mencatat mentor milik koordinator baru (Andi), bukan koordinator lama (Budi)
        $latestLog = \App\Models\ActivityLog::where('action', 'project_updated')->latest('id')->firstOrFail();
        $this->assertSame($superAdmin->mentorProfile->id, (int) $latestLog->mentor_id);

        // 2. Hapus berkas PDF dengan remove_document=1 membersihkan kolom dan berkas di disk
        $replacedPath = $project->document_path;
        $this->actingAs($admin)
            ->patch(route('dashboard.projects.update', $project), [
                'title' => 'Sistem Survei Lintas Tim v2',
                'category' => 'APLIKASI_WEB',
                'description' => 'PDF dihapus.',
                'members' => [
                    ['intern_id' => $kaspul->internProfile->id, 'role_name' => 'Project Lead'],
                    ['intern_id' => $nadia->internProfile->id, 'role_name' => 'Frontend'],
                ],
                'links' => [['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/survei-tim']],
                'remove_document' => '1',
            ])
            ->assertRedirect(route('dashboard.projects.show', $project));

        $project->refresh();
        $this->assertNull($project->document_path);
        $this->assertNull($project->document_name);
        Storage::disk('local')->assertMissing($replacedPath);
    }
}

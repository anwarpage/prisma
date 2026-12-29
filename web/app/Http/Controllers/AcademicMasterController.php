<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Services\GovernanceAuditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AcademicMasterController extends Controller
{
    public const INSTITUTION_TYPES = [
        'UNIVERSITAS' => 'Universitas',
        'POLITEKNIK' => 'Politeknik',
        'SEKOLAH_TINGGI' => 'Sekolah Tinggi',
        'SMK' => 'SMK / SMA / Sederajat',
        'LAINNYA' => 'Institusi Lainnya',
    ];

    public const MAJOR_CATEGORIES = [
        'IT' => 'Teknologi Informasi / Komputer',
        'STATISTIKA' => 'Statistika & Matematika',
        'EKONOMI' => 'Ekonomi & Bisnis',
        'SOSIAL' => 'Ilmu Sosial & Humaniora',
        'ADMINISTRASI' => 'Administrasi & Manajemen',
        'LAINNYA' => 'Rumpun Lainnya',
    ];

    public function storeInstitution(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $request->merge(['canonical_name' => $this->normalizeCanonicalName((string) $request->input('canonical_name'))]);

        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'min:2', 'max:160', Rule::unique('institutions', 'canonical_name')],
            'type' => ['nullable', Rule::in(array_keys(self::INSTITUTION_TYPES))],
        ], [
            'canonical_name.unique' => 'Nama institusi tersebut sudah terdaftar.',
        ]);

        Institution::create([
            'canonical_name' => $data['canonical_name'],
            'type' => $data['type'] ?: 'UNIVERSITAS',
        ]);

        return $this->backToAcademic($request, 'institutions')
            ->with('status', 'Institusi "'.$data['canonical_name'].'" berhasil ditambahkan.');
    }

    public function updateInstitution(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $request->merge(['canonical_name' => $this->normalizeCanonicalName((string) $request->input('canonical_name'))]);

        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'min:2', 'max:160', Rule::unique('institutions', 'canonical_name')->ignore($institution->id)],
            'type' => ['nullable', Rule::in(array_keys(self::INSTITUTION_TYPES))],
        ], [
            'canonical_name.unique' => 'Nama institusi tersebut sudah digunakan institusi lain.',
        ]);

        $institution->update([
            'canonical_name' => $data['canonical_name'],
            'type' => $data['type'] ?? $institution->type,
        ]);

        return $this->backToAcademic($request, 'institutions')
            ->with('status', 'Institusi "'.$institution->canonical_name.'" berhasil diperbarui.');
    }

    public function mergeInstitution(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $data = $request->validate([
            'target_institution_id' => [
                'required',
                'integer',
                Rule::exists('institutions', 'id'),
                Rule::notIn([$institution->id]),
            ],
        ], [
            'target_institution_id.required' => 'Pilih institusi tujuan penggabungan.',
            'target_institution_id.not_in' => 'Institusi tujuan tidak boleh sama dengan institusi sumber.',
        ]);

        $target = Institution::findOrFail((int) $data['target_institution_id']);
        $sourceName = $institution->canonical_name;
        $movedInterns = 0;
        $movedLetters = 0;

        DB::transaction(function () use ($institution, $target, &$movedInterns, &$movedLetters) {
            $movedInterns = InternProfile::where('institution_id', $institution->id)
                ->update(['institution_id' => $target->id]);
            $movedLetters = InternshipLetter::where('institution_id', $institution->id)
                ->update(['institution_id' => $target->id]);

            $target->update([
                'aliases' => $this->mergeAliases($target->aliases, $institution->aliases, $institution->canonical_name, $target->canonical_name),
            ]);
            $institution->delete();
        });

        GovernanceAuditor::record(
            action: 'institution_merged',
            reason: 'Gabung "'.$sourceName.'" ke "'.$target->canonical_name.'" ('.$movedInterns.' peserta, '.$movedLetters.' surat)',
            metadata: [
                'source_name' => $sourceName,
                'target_id' => $target->id,
                'target_name' => $target->canonical_name,
                'moved_interns' => $movedInterns,
                'moved_letters' => $movedLetters,
            ]
        );

        return $this->backToAcademic($request, 'institutions')
            ->with('status', 'Institusi "'.$sourceName.'" digabungkan ke "'.$target->canonical_name.'" ('.$movedInterns.' peserta & '.$movedLetters.' dokumen dipindahkan).');
    }

    public function destroyInstitution(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        if ($institution->interns()->exists() || $institution->letters()->exists()) {
            return $this->backToAcademic($request, 'institutions')
                ->withErrors(['academic' => 'Institusi "'.$institution->canonical_name.'" masih terhubung dengan peserta atau dokumen. Gunakan fitur Gabungkan jika ingin merapikan duplikat.']);
        }

        $name = $institution->canonical_name;
        $institution->delete();

        return $this->backToAcademic($request, 'institutions')
            ->with('status', 'Institusi "'.$name.'" berhasil dihapus.');
    }

    public function storeMajor(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $request->merge(['canonical_name' => $this->normalizeCanonicalName((string) $request->input('canonical_name'))]);

        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'min:2', 'max:160', Rule::unique('majors', 'canonical_name')],
            'category' => ['nullable', Rule::in(array_keys(self::MAJOR_CATEGORIES))],
        ], [
            'canonical_name.unique' => 'Nama program studi/jurusan tersebut sudah terdaftar.',
        ]);

        Major::create([
            'canonical_name' => $data['canonical_name'],
            'category' => ! empty($data['category']) ? trim($data['category']) : 'LAINNYA',
        ]);

        return $this->backToAcademic($request, 'majors')
            ->with('status', 'Program studi "'.$data['canonical_name'].'" berhasil ditambahkan.');
    }

    public function updateMajor(Request $request, Major $major): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $request->merge(['canonical_name' => $this->normalizeCanonicalName((string) $request->input('canonical_name'))]);

        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'min:2', 'max:160', Rule::unique('majors', 'canonical_name')->ignore($major->id)],
            'category' => ['nullable', Rule::in(array_keys(self::MAJOR_CATEGORIES))],
        ], [
            'canonical_name.unique' => 'Nama program studi/jurusan tersebut sudah digunakan entri lain.',
        ]);

        $major->update([
            'canonical_name' => $data['canonical_name'],
            'category' => ! empty($data['category']) ? trim((string) $data['category']) : ($major->category ?: 'LAINNYA'),
        ]);

        return $this->backToAcademic($request, 'majors')
            ->with('status', 'Program studi "'.$major->canonical_name.'" berhasil diperbarui.');
    }

    public function mergeMajor(Request $request, Major $major): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $data = $request->validate([
            'target_major_id' => [
                'required',
                'integer',
                Rule::exists('majors', 'id'),
                Rule::notIn([$major->id]),
            ],
        ], [
            'target_major_id.required' => 'Pilih program studi tujuan penggabungan.',
            'target_major_id.not_in' => 'Program studi tujuan tidak boleh sama dengan sumber.',
        ]);

        $target = Major::findOrFail((int) $data['target_major_id']);
        $sourceName = $major->canonical_name;
        $movedInterns = 0;

        DB::transaction(function () use ($major, $target, &$movedInterns) {
            $movedInterns = InternProfile::where('major_id', $major->id)
                ->update(['major_id' => $target->id]);

            $target->update([
                'aliases' => $this->mergeAliases($target->aliases, $major->aliases, $major->canonical_name, $target->canonical_name),
            ]);
            $major->delete();
        });

        GovernanceAuditor::record(
            action: 'major_merged',
            reason: 'Gabung "'.$sourceName.'" ke "'.$target->canonical_name.'" ('.$movedInterns.' peserta)',
            metadata: [
                'source_name' => $sourceName,
                'target_id' => $target->id,
                'target_name' => $target->canonical_name,
                'moved_interns' => $movedInterns,
            ]
        );

        return $this->backToAcademic($request, 'majors')
            ->with('status', 'Program studi "'.$sourceName.'" digabungkan ke "'.$target->canonical_name.'" ('.$movedInterns.' peserta dipindahkan).');
    }

    public function destroyMajor(Request $request, Major $major): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        if ($major->interns()->exists()) {
            return $this->backToAcademic($request, 'majors')
                ->withErrors(['academic' => 'Program studi "'.$major->canonical_name.'" masih terhubung dengan peserta magang. Gunakan fitur Gabungkan jika ingin merapikan duplikat.']);
        }

        $name = $major->canonical_name;
        $major->delete();

        return $this->backToAcademic($request, 'majors')
            ->with('status', 'Program studi "'.$name.'" berhasil dihapus.');
    }

    private function normalizeCanonicalName(string $raw): string
    {
        return (string) preg_replace('/\s+/', ' ', trim($raw));
    }

    /**
     * @param  array<int, string>|null  $targetAliases
     * @param  array<int, string>|null  $sourceAliases
     * @return list<string>|null
     */
    private function mergeAliases(?array $targetAliases, ?array $sourceAliases, string $sourceName, string $targetName): ?array
    {
        $merged = collect($targetAliases ?? [])
            ->merge($sourceAliases ?? [])
            ->push($sourceName)
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '' && mb_strtolower($v) !== mb_strtolower($targetName))
            ->unique(fn ($v) => mb_strtolower($v))
            ->values()
            ->all();

        return $merged ?: null;
    }

    private function backToAcademic(Request $request, string $defaultSub): RedirectResponse
    {
        $sub = in_array($request->input('academic_sub'), ['institutions', 'majors'], true)
            ? (string) $request->input('academic_sub')
            : $defaultSub;

        return redirect()->route('dashboard', [
            'tab' => 'settings',
            'section' => 'academic',
            'academic_sub' => $sub,
        ]);
    }
}

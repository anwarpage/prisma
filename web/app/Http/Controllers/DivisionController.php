<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\MentorProfile;
use App\Services\GovernanceAuditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DivisionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('divisions.manage');

        $name = preg_replace('/\s+/', ' ', trim((string) $request->input('name')));
        $request->merge(['name' => $name]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('divisions', 'name')],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'name.unique' => 'Nama divisi/fungsi tersebut sudah terdaftar.',
        ]);

        $nextOrder = (int) (Division::max('sort_order') ?? 0) + 1;
        $division = Division::create([
            'name' => $data['name'],
            'slug' => Division::uniqueSlugFor($data['name']),
            'description' => ! empty($data['description']) ? trim($data['description']) : null,
            'is_active' => true,
            'sort_order' => $data['sort_order'] ?? $nextOrder,
        ]);

        GovernanceAuditor::record(
            action: 'division_created',
            metadata: [
                'division_id' => $division->id,
                'division_name' => $division->name,
            ]
        );

        return redirect()->route('dashboard', $this->redirectParams($request))
            ->with('status', 'Divisi/fungsi "'.$division->name.'" berhasil ditambahkan.');
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        Gate::authorize('divisions.manage');

        $name = preg_replace('/\s+/', ' ', trim((string) $request->input('name')));
        $request->merge(['name' => $name]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('divisions', 'name')->ignore($division->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'name.unique' => 'Nama divisi/fungsi tersebut sudah digunakan divisi lain.',
        ]);

        $oldName = $division->name;
        DB::transaction(function () use ($division, $data) {
            $division->update([
                'name' => $data['name'],
                'slug' => Division::uniqueSlugFor($data['name'], $division->id),
                'description' => ! empty($data['description']) ? trim($data['description']) : null,
                'sort_order' => $data['sort_order'] ?? $division->sort_order,
            ]);

            MentorProfile::where('division_id', $division->id)->update([
                'bps_division' => $division->name,
            ]);
        });

        GovernanceAuditor::record(
            action: 'division_updated',
            metadata: [
                'division_id' => $division->id,
                'old_name' => $oldName,
                'division_name' => $division->name,
            ]
        );

        return redirect()->route('dashboard', $this->redirectParams($request))
            ->with('status', 'Divisi/fungsi "'.$division->name.'" berhasil diperbarui.');
    }

    public function toggleActive(Request $request, Division $division): RedirectResponse
    {
        Gate::authorize('divisions.manage');

        $redirectParams = $this->redirectParams($request);

        if ($division->is_active && ! $division->canBeArchived()) {
            return redirect()->route('dashboard', $redirectParams)
                ->withErrors(['division' => 'Pindahkan terlebih dahulu seluruh pembimbing aktif dari divisi "'.$division->name.'" sebelum mengarsipkannya.']);
        }

        $nextState = ! $division->is_active;
        $division->update(['is_active' => $nextState]);

        GovernanceAuditor::record(
            action: $nextState ? 'division_reactivated' : 'division_archived',
            metadata: [
                'division_id' => $division->id,
                'division_name' => $division->name,
            ]
        );

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', 'Divisi/fungsi "'.$division->name.'" '.($nextState ? 'diaktifkan kembali.' : 'diarsipkan.'));
    }

    public function destroy(Request $request, Division $division): RedirectResponse
    {
        Gate::authorize('divisions.manage');

        $redirectParams = $this->redirectParams($request);

        if (! $division->canBeHardDeleted()) {
            return redirect()->route('dashboard', $redirectParams)
                ->withErrors(['division' => 'Divisi "'.$division->name.'" sudah terhubung dengan data pembimbing. Gunakan Arsipkan Divisi agar riwayat tetap terjaga.']);
        }

        $divId = $division->id;
        $divName = $division->name;
        $division->delete();

        GovernanceAuditor::record(
            action: 'division_deleted',
            metadata: [
                'division_id' => $divId,
                'division_name' => $divName,
            ]
        );

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', 'Divisi/fungsi "'.$divName.'" berhasil dihapus permanen.');
    }

    /** @return array<string, mixed> */
    private function redirectParams(Request $request): array
    {
        $params = ['tab' => $request->input('redirect_tab', 'settings')];
        if ($params['tab'] === 'settings') {
            $params['section'] = $request->input('redirect_section', 'office');
        }

        return $params;
    }
}

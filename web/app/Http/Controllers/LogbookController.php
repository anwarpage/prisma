<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\DailyLogbook;
use App\Models\InternProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LogbookController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isIntern() && $user->internProfile, 403, 'Hanya peserta magang aktif yang dapat mengisi logbook harian.');

        $intern = $user->internProfile;
        abort_unless($intern->is_current && ! $intern->is_locked, 403, 'Pengisian logbook harian hanya dibuka selama masa magang aktif.');

        $window = AppSetting::logbookSubmissionWindow();
        if (! $window['is_open']) {
            return back()->withErrors([
                'log_date' => 'Pengisian logbook harian hanya dibuka pukul '.$window['open'].'–'.$window['close'].' WITA (saat ini pukul '.$window['current_time'].' WITA).',
            ])->withInput();
        }

        $lateMeta = $this->resolveLateMeta($request->input('log_date'), $window['grace_days']);
        $data = $this->validateLogbook($request, $intern, requiresLateReason: $lateMeta['requires_manual_review']);
        $isWorking = in_array($data['attendance_status'], ['HADIR', 'DINAS_LUAR'], true);
        $checkIn = $isWorking ? ($data['check_in_time'] ?: AppSetting::workdayStart()) : null;
        $checkOut = $isWorking ? ($data['check_out_time'] ?: AppSetting::workdayEnd()) : null;
        $outputResult = isset($data['output_result']) && trim((string) $data['output_result']) !== ''
            ? trim((string) $data['output_result'])
            : null;
        $lateReason = $lateMeta['is_late'] && isset($data['late_reason']) && trim((string) $data['late_reason']) !== ''
            ? trim((string) $data['late_reason'])
            : null;

        $dateFormatted = Carbon::parse($data['log_date'])->format('d M Y');
        $monthParam = Carbon::parse($data['log_date'])->format('Y-m');
        $uploadedPhoto = $request->hasFile('photo_file')
            ? $request->file('photo_file')->store('private/logbooks', 'local')
            : null;
        $oldPhotoToDelete = null;

        try {
            $result = DB::transaction(function () use ($intern, $data, $user, $dateFormatted, $monthParam, $checkIn, $checkOut, $outputResult, $lateMeta, $lateReason, $uploadedPhoto, $request, &$oldPhotoToDelete): string {
                $existing = DailyLogbook::where('intern_id', $intern->id)
                    ->whereDate('log_date', $data['log_date'])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if ($existing->approval_status === 'APPROVED') {
                        return 'approved';
                    }
                    if ($request->boolean('prevent_overwrite')) {
                        return 'exists';
                    }

                    $nextPhotoPath = $existing->photo_path;
                    if ($uploadedPhoto !== null) {
                        $oldPhotoToDelete = $existing->photo_path;
                        $nextPhotoPath = $uploadedPhoto;
                    } elseif ($request->boolean('remove_photo') && $existing->photo_path) {
                        $oldPhotoToDelete = $existing->photo_path;
                        $nextPhotoPath = null;
                    }

                    $existing->update([
                        'attendance_status' => $data['attendance_status'],
                        'check_in_time' => $checkIn,
                        'check_out_time' => $checkOut,
                        'activity_title' => trim($data['activity_title']),
                        'activity_description' => trim($data['activity_description']),
                        'output_result' => $outputResult,
                        'photo_path' => $nextPhotoPath,
                        'late_reason' => $existing->is_late_submission ? ($lateReason ?? $existing->late_reason) : null,
                        'approval_status' => 'PENDING',
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                    ]);

                    ActivityLogger::record(
                        category: 'LOGBOOK',
                        action: 'logbook_updated',
                        title: $user->name.' memperbarui logbook harian '.$dateFormatted,
                        description: DailyLogbook::ATTENDANCE_STATUSES[$data['attendance_status']].' · '.trim($data['activity_title']),
                        internId: $intern->id,
                        mentorId: $intern->mentor_id,
                        targetTab: 'logbooks',
                        targetUrl: route('dashboard', ['tab' => 'logbooks', 'month' => $monthParam, 'filter_intern' => $intern->id]),
                    );

                    return 'updated';
                }

                DailyLogbook::create([
                    'intern_id' => $intern->id,
                    'log_date' => $data['log_date'],
                    'attendance_status' => $data['attendance_status'],
                    'check_in_time' => $checkIn,
                    'check_out_time' => $checkOut,
                    'activity_title' => trim($data['activity_title']),
                    'activity_description' => trim($data['activity_description']),
                    'output_result' => $outputResult,
                    'photo_path' => $uploadedPhoto,
                    'is_late_submission' => $lateMeta['is_late'],
                    'late_days' => $lateMeta['late_days'],
                    'late_reason' => $lateReason,
                    'requires_manual_review' => $lateMeta['requires_manual_review'],
                    'approval_status' => 'PENDING',
                ]);

                $latePrefix = $lateMeta['requires_manual_review']
                    ? 'mengajukan logbook susulan (lewat batas +'.$lateMeta['late_days'].' hari) '
                    : ($lateMeta['is_late'] ? 'mencatat logbook susulan (+'.$lateMeta['late_days'].' hari) ' : 'mencatat logbook harian ');

                ActivityLogger::record(
                    category: 'LOGBOOK',
                    action: 'logbook_created',
                    title: $user->name.' '.$latePrefix.$dateFormatted.' ('.DailyLogbook::ATTENDANCE_STATUSES[$data['attendance_status']].')',
                    description: trim($data['activity_title']),
                    internId: $intern->id,
                    mentorId: $intern->mentor_id,
                    targetTab: 'logbooks',
                    targetUrl: route('dashboard', ['tab' => 'logbooks', 'month' => $monthParam, 'filter_intern' => $intern->id]),
                );

                return 'created';
            });
        } catch (UniqueConstraintViolationException) {
            if ($uploadedPhoto !== null) {
                Storage::disk('local')->delete($uploadedPhoto);
            }

            return back()->withErrors([
                'log_date' => 'Logbook tanggal '.$dateFormatted.' baru saja tersimpan. Muat ulang halaman untuk memperbaruinya.',
            ])->withInput();
        } catch (\Throwable $e) {
            if ($uploadedPhoto !== null) {
                Storage::disk('local')->delete($uploadedPhoto);
            }
            throw $e;
        }

        if ($result === 'exists') {
            if ($uploadedPhoto !== null) {
                Storage::disk('local')->delete($uploadedPhoto);
            }

            return back()->withErrors([
                'log_date' => 'Logbook tanggal '.$dateFormatted.' sudah tercatat. Buka entri tanggal tersebut dari daftar untuk mengeditnya.',
            ])->withInput();
        }

        if ($result === 'approved') {
            if ($uploadedPhoto !== null) {
                Storage::disk('local')->delete($uploadedPhoto);
            }

            return back()->withErrors([
                'log_date' => 'Logbook tanggal '.$dateFormatted.' sudah disetujui pembimbing dan tidak dapat diubah.',
            ])->withInput();
        }

        if ($oldPhotoToDelete && str_starts_with($oldPhotoToDelete, 'private/logbooks/') && $oldPhotoToDelete !== $uploadedPhoto) {
            Storage::disk('local')->delete($oldPhotoToDelete);
        }

        $statusMsg = match (true) {
            $result === 'updated' => 'Logbook harian tanggal '.$dateFormatted.' berhasil diperbarui.',
            $lateMeta['requires_manual_review'] => 'Pengajuan logbook susulan tanggal '.$dateFormatted.' berhasil dikirim dan menunggu peninjauan manual pembimbing.',
            $lateMeta['is_late'] => 'Logbook susulan tanggal '.$dateFormatted.' berhasil disimpan.',
            default => 'Logbook harian tanggal '.$dateFormatted.' berhasil disimpan.',
        };

        return redirect()->route('dashboard', ['tab' => 'logbooks', 'month' => $monthParam])
            ->with('status', $statusMsg);
    }

    public function update(Request $request, DailyLogbook $logbook): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $intern = $user->isIntern() ? $user->internProfile : null;

        abort_unless(
            $intern && $logbook->intern_id === $intern->id && $intern->is_current && ! $intern->is_locked,
            403,
            'Anda hanya dapat mengubah logbook milik Anda sendiri selama magang aktif.'
        );
        abort_if(
            $logbook->approval_status === 'APPROVED',
            403,
            'Logbook yang sudah disetujui pembimbing terkunci dan tidak dapat diubah.'
        );

        $data = $this->validateLogbook(
            $request,
            $intern,
            ignoreDateRule: true,
            requiresLateReason: (bool) $logbook->requires_manual_review
        );
        $isWorking = in_array($data['attendance_status'], ['HADIR', 'DINAS_LUAR'], true);
        $checkIn = $isWorking ? ($data['check_in_time'] ?: AppSetting::workdayStart()) : null;
        $checkOut = $isWorking ? ($data['check_out_time'] ?: AppSetting::workdayEnd()) : null;
        $outputResult = isset($data['output_result']) && trim((string) $data['output_result']) !== ''
            ? trim((string) $data['output_result'])
            : null;
        $lateReason = $logbook->is_late_submission
            ? (isset($data['late_reason']) && trim((string) $data['late_reason']) !== '' ? trim((string) $data['late_reason']) : $logbook->late_reason)
            : null;
        $wasRevision = $logbook->approval_status === 'REVISION';

        $oldPhoto = $logbook->photo_path;
        $uploadedPhoto = $request->hasFile('photo_file')
            ? $request->file('photo_file')->store('private/logbooks', 'local')
            : null;
        $removePhoto = $request->boolean('remove_photo') && $uploadedPhoto === null;

        $nextPhotoPath = $uploadedPhoto !== null
            ? $uploadedPhoto
            : ($removePhoto ? null : $oldPhoto);

        try {
            $logbook->update([
                'attendance_status' => $data['attendance_status'],
                'check_in_time' => $checkIn,
                'check_out_time' => $checkOut,
                'activity_title' => trim($data['activity_title']),
                'activity_description' => trim($data['activity_description']),
                'output_result' => $outputResult,
                'photo_path' => $nextPhotoPath,
                'late_reason' => $lateReason,
                'approval_status' => 'PENDING',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
        } catch (\Throwable $e) {
            if ($uploadedPhoto !== null) {
                Storage::disk('local')->delete($uploadedPhoto);
            }
            throw $e;
        }

        if ($oldPhoto && str_starts_with($oldPhoto, 'private/logbooks/') && $oldPhoto !== $nextPhotoPath) {
            Storage::disk('local')->delete($oldPhoto);
        }

        ActivityLogger::record(
            category: 'LOGBOOK',
            action: $wasRevision ? 'logbook_revised' : 'logbook_updated',
            title: $user->name.($wasRevision ? ' mengirim ulang revisi logbook ' : ' memperbarui logbook ').$logbook->log_date->format('d M Y'),
            description: trim($data['activity_title']),
            internId: $intern->id,
            mentorId: $intern->mentor_id,
            targetTab: 'logbooks',
            targetUrl: route('dashboard', ['tab' => 'logbooks', 'month' => $logbook->log_date->format('Y-m'), 'filter_intern' => $intern->id]),
        );

        return redirect()->route('dashboard', ['tab' => 'logbooks', 'month' => $logbook->log_date->format('Y-m')])
            ->with('status', ($wasRevision ? 'Revisi logbook tanggal ' : 'Logbook tanggal ').$logbook->log_date->format('d M Y').' berhasil dikirim ulang ke pembimbing.');
    }

    public function destroy(DailyLogbook $logbook): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $intern = $user->isIntern() ? $user->internProfile : null;
        $logbook->loadMissing('intern.user');

        abort_if(
            $logbook->approval_status === 'APPROVED',
            403,
            'Logbook yang sudah disetujui pembimbing terkunci permanen dan tidak dapat dihapus.'
        );

        abort_unless(
            $user->isOperationalManager()
            || ($intern && $logbook->intern_id === $intern->id && $intern->is_current && ! $intern->is_locked),
            403,
            'Anda tidak memiliki izin untuk menghapus entri logbook ini.'
        );

        $month = $logbook->log_date->format('Y-m');
        $dateLabel = $logbook->log_date->format('d M Y');
        $oldPhoto = $logbook->photo_path;
        $targetInternId = $logbook->intern_id;
        $targetMentorId = $logbook->intern?->mentor_id;
        $targetTitle = $logbook->activity_title;
        $logbook->delete();

        if ($oldPhoto && str_starts_with($oldPhoto, 'private/logbooks/')) {
            Storage::disk('local')->delete($oldPhoto);
        }

        ActivityLogger::record(
            category: 'LOGBOOK',
            action: 'logbook_deleted',
            title: $user->name.' menghapus entri logbook tanggal '.$dateLabel,
            description: $targetTitle,
            internId: $targetInternId,
            mentorId: $targetMentorId,
            targetTab: 'logbooks',
            targetUrl: route('dashboard', ['tab' => 'logbooks', 'month' => $month]),
        );

        return redirect()->route('dashboard', ['tab' => 'logbooks', 'month' => $month])
            ->with('status', 'Entri logbook tanggal '.$dateLabel.' berhasil dihapus.');
    }

    public function review(Request $request, DailyLogbook $logbook): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $logbook->loadMissing('intern.user');

        abort_unless(
            $user->supervisesIntern($logbook->intern),
            403,
            'Hanya pembimbing aktif peserta ini yang dapat memverifikasi logbook.'
        );

        $data = $request->validate([
            'approval_status' => ['required', Rule::in(['APPROVED', 'REVISION'])],
            'mentor_note' => [
                Rule::requiredIf(fn () => $request->input('approval_status') === 'REVISION'),
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'mentor_note.required' => 'Tuliskan catatan revisi agar peserta mengetahui bagian logbook yang perlu diperbaiki.',
        ]);

        $logbook->update([
            'approval_status' => $data['approval_status'],
            'mentor_note' => ! empty($data['mentor_note']) ? trim($data['mentor_note']) : null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        $verb = $data['approval_status'] === 'APPROVED' ? 'menyetujui' : 'meminta revisi';
        ActivityLogger::record(
            category: 'LOGBOOK',
            action: $data['approval_status'] === 'APPROVED' ? 'logbook_approved' : 'logbook_revision',
            title: $user->name.' '.$verb.' logbook '.($logbook->intern?->user?->name ?? 'peserta').' ('.$logbook->log_date->format('d M Y').')',
            description: $logbook->mentor_note,
            internId: $logbook->intern_id,
            mentorId: $user->mentorProfile->id,
            targetTab: 'logbooks',
            targetUrl: route('dashboard', ['tab' => 'logbooks', 'month' => $logbook->log_date->format('Y-m'), 'filter_intern' => $logbook->intern_id]),
        );

        $redirectParams = ['tab' => 'logbooks', 'month' => $logbook->log_date->format('Y-m')];
        if ($request->filled('filter_intern')) {
            $redirectParams['filter_intern'] = $request->integer('filter_intern');
        }
        if ($request->filled('view')) {
            $redirectParams['view'] = (string) $request->input('view');
        }
        if ($request->input('redirect_to') === 'intern-detail') {
            return redirect()->route('dashboard.interns.show', ['intern' => $logbook->intern_id, 'section' => 'logbooks', 'month' => $logbook->log_date->format('Y-m')])
                ->with('status', 'Logbook tanggal '.$logbook->log_date->format('d M Y').' berhasil '.($data['approval_status'] === 'APPROVED' ? 'disetujui.' : 'dikembalikan untuk revisi.'));
        }

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', 'Logbook '.($logbook->intern?->user?->name ?? '').' tanggal '.$logbook->log_date->format('d M Y').' berhasil '.($data['approval_status'] === 'APPROVED' ? 'disetujui.' : 'dikembalikan untuk revisi.'));
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canMentor() && $user->mentorProfile, 403, 'Hanya pembimbing BPS yang dapat menyetujui logbook massal.');

        $data = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'intern_id' => ['nullable', 'integer', 'exists:intern_profiles,id'],
            'logbook_ids' => ['nullable', 'array'],
            'logbook_ids.*' => ['integer'],
            'view' => ['nullable', 'string', 'max:30'],
        ]);

        [$year, $month] = array_map('intval', explode('-', $data['month']));
        $mentorId = $user->mentorProfile->id;

        $baseQuery = DailyLogbook::query()
            ->where('approval_status', 'PENDING')
            ->forYearMonth($year, $month)
            ->whereHas('intern', fn ($q) => $q->where('mentor_id', $mentorId));

        if (! empty($data['logbook_ids'])) {
            $baseQuery->whereIn('id', array_map('intval', $data['logbook_ids']));
        }

        if (! empty($data['intern_id'])) {
            $targetIntern = InternProfile::findOrFail((int) $data['intern_id']);
            abort_unless($targetIntern->mentor_id === $mentorId, 403, 'Anda hanya dapat menyetujui logbook peserta bimbingan aktif Anda.');
            $baseQuery->where('intern_id', $targetIntern->id);
        }

        // Opsi 3A: Entri susulan melewati batas toleransi wajib ditinjau manual (dikecualikan dari persetujuan massal)
        $skippedManualCount = (clone $baseQuery)->where('requires_manual_review', true)->count();
        $query = (clone $baseQuery)->where('requires_manual_review', false);

        $count = 0;
        DB::transaction(function () use ($query, $user, &$count) {
            $count = $query->update([
                'approval_status' => 'APPROVED',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        if ($count > 0) {
            ActivityLogger::record(
                category: 'LOGBOOK',
                action: 'logbook_bulk_approved',
                title: $user->name.' menyetujui '.$count.' logbook bulan '.Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y'),
                internId: ! empty($data['intern_id']) ? (int) $data['intern_id'] : null,
                mentorId: $mentorId,
                targetTab: 'logbooks',
                targetUrl: route('dashboard', ['tab' => 'logbooks', 'month' => $data['month']]),
            );
        }

        $redirectParams = ['tab' => 'logbooks', 'month' => $data['month']];
        if (! empty($data['intern_id'])) {
            $redirectParams['filter_intern'] = (int) $data['intern_id'];
        }
        if (! empty($data['view'])) {
            $redirectParams['view'] = (string) $data['view'];
        }

        $message = $count > 0
            ? $count.' logbook menunggu verifikasi berhasil disetujui.'
            : 'Tidak ada logbook reguler yang dapat disetujui massal pada pilihan tersebut.';
        if ($skippedManualCount > 0) {
            $message .= ' '.$skippedManualCount.' entri susulan lewat batas dilewati karena wajib ditinjau satu per satu.';
        }

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', $message);
    }

    public function exportPdf(Request $request): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $monthParam = now()->format('Y-m');
        }
        [$year, $month] = array_map('intval', explode('-', $monthParam));
        abort_unless($month >= 1 && $month <= 12 && $year >= 2020 && $year <= 2100, 422, 'Bulan tidak valid.');

        if ($user->isIntern()) {
            $intern = $user->internProfile;
            abort_unless($intern !== null, 403);
        } else {
            $internId = $request->integer('intern_id');
            abort_unless($internId > 0, 422, 'Pilih peserta terlebih dahulu untuk mengunduh PDF logbook bulanan.');
            $intern = InternProfile::findOrFail($internId);

            if ($user->isMentor()) {
                abort_unless(
                    $intern->wasMentoredBy($user->mentorProfile?->id),
                    403,
                    'Anda hanya dapat mengunduh logbook peserta yang pernah atau sedang Anda bimbing.'
                );
            }
        }

        $intern->load(['user', 'institution', 'major', 'mentor.user']);

        $entries = DailyLogbook::where('intern_id', $intern->id)
            ->forYearMonth($year, $month)
            ->with('reviewer:id,name')
            ->orderBy('log_date')
            ->get();

        $monthDate = Carbon::create($year, $month, 1);
        $monthLabel = $monthDate->locale('id')->translatedFormat('F Y');

        $summary = [
            'total' => $entries->count(),
            'hadir' => $entries->where('attendance_status', 'HADIR')->count(),
            'dinas_luar' => $entries->where('attendance_status', 'DINAS_LUAR')->count(),
            'izin' => $entries->where('attendance_status', 'IZIN')->count(),
            'sakit' => $entries->where('attendance_status', 'SAKIT')->count(),
            'approved' => $entries->where('approval_status', 'APPROVED')->count(),
            'pending' => $entries->where('approval_status', 'PENDING')->count(),
            'revision' => $entries->where('approval_status', 'REVISION')->count(),
        ];

        $pdf = Pdf::loadView('pdf.monthly-logbook', [
            'intern' => $intern,
            'entries' => $entries,
            'monthLabel' => $monthLabel,
            'monthParam' => $monthParam,
            'summary' => $summary,
            'pdfIdentity' => AppSetting::pdfIdentity(),
            'printedAt' => now()->locale('id')->translatedFormat('d F Y, H:i'),
        ])->setPaper('a4', 'portrait');

        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '_', $intern->user?->name ?? 'Peserta');
        $filename = 'Logbook-'.$safeName.'-'.$monthParam.'.pdf';

        if ($request->boolean('inline')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Hitung status keterlambatan pengisian berdasarkan tanggal logbook vs hari ini.
     *
     * @return array{is_late: bool, late_days: int, requires_manual_review: bool}
     */
    private function resolveLateMeta(mixed $logDateValue, int $graceDays): array
    {
        if (! is_string($logDateValue) || trim($logDateValue) === '') {
            return ['is_late' => false, 'late_days' => 0, 'requires_manual_review' => false];
        }

        try {
            $parsed = Carbon::parse($logDateValue)->startOfDay();
        } catch (\Throwable) {
            return ['is_late' => false, 'late_days' => 0, 'requires_manual_review' => false];
        }

        $daysLate = (int) $parsed->diffInDays(today(), false);
        if ($daysLate <= 0) {
            return ['is_late' => false, 'late_days' => 0, 'requires_manual_review' => false];
        }

        return [
            'is_late' => true,
            'late_days' => $daysLate,
            'requires_manual_review' => $daysLate > max(0, $graceDays),
        ];
    }

    private function validateLogbook(
        Request $request,
        InternProfile $intern,
        bool $ignoreDateRule = false,
        bool $requiresLateReason = false
    ): array {
        $dateRules = $ignoreDateRule
            ? ['nullable', 'date']
            : [
                'required',
                'date',
                'before_or_equal:today',
                function (string $attr, mixed $value, \Closure $fail) use ($intern): void {
                    if (! $value) {
                        return;
                    }
                    $d = Carbon::parse($value)->startOfDay();
                    if ($intern->start_date && $d->lt($intern->start_date->copy()->startOfDay())) {
                        $fail('Tanggal logbook tidak boleh sebelum tanggal mulai magang ('.$intern->start_date->format('d M Y').').');
                    }
                    if ($intern->end_date && $d->gt($intern->end_date->copy()->startOfDay())) {
                        $fail('Tanggal logbook tidak boleh melewati tanggal selesai magang ('.$intern->end_date->format('d M Y').').');
                    }
                },
            ];

        $status = (string) $request->input('attendance_status', 'HADIR');
        $needsTime = in_array($status, ['HADIR', 'DINAS_LUAR'], true);

        return $request->validate([
            'log_date' => $dateRules,
            'attendance_status' => ['required', Rule::in(array_keys(DailyLogbook::ATTENDANCE_STATUSES))],
            'check_in_time' => [$needsTime ? 'required' : 'nullable', 'nullable', 'date_format:H:i'],
            'check_out_time' => [
                $needsTime ? 'required' : 'nullable',
                'nullable',
                'date_format:H:i',
                $needsTime && $request->filled('check_in_time') ? 'after:check_in_time' : 'nullable',
            ],
            'activity_title' => ['required', 'string', 'min:3', 'max:180'],
            'activity_description' => ['required', 'string', 'min:10', 'max:2000'],
            'output_result' => $needsTime
                ? ['required', 'string', 'min:3', 'max:255']
                : ['nullable', 'string', 'max:255'],
            'late_reason' => $requiresLateReason
                ? ['required', 'string', 'min:10', 'max:500']
                : ['nullable', 'string', 'max:500'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'log_date.required' => 'Tanggal logbook harian wajib diisi.',
            'log_date.before_or_equal' => 'Tanggal logbook harian tidak boleh di masa depan.',
            'check_in_time.required' => 'Jam masuk wajib diisi.',
            'check_in_time.date_format' => 'Format jam masuk harus valid (HH:MM, 00:00–23:59).',
            'check_out_time.required' => 'Jam pulang wajib diisi.',
            'check_out_time.date_format' => 'Format jam pulang harus valid (HH:MM, 00:00–23:59).',
            'check_out_time.after' => 'Jam pulang harus lebih akhir daripada jam masuk.',
            'activity_title.required' => 'Ringkasan kegiatan / alasan wajib diisi.',
            'activity_title.min' => 'Ringkasan aktivitas minimal 3 karakter.',
            'activity_description.required' => 'Uraian kegiatan / penjelasan wajib diisi.',
            'activity_description.min' => 'Uraian kegiatan / keterangan minimal 10 karakter.',
            'output_result.required' => 'Luaran / hasil kerja wajib diisi.',
            'output_result.min' => 'Luaran / hasil kerja minimal 3 karakter.',
            'late_reason.required' => 'Karena melewati batas toleransi pengisian, alasan pengisian susulan wajib diisi minimal 10 karakter.',
            'late_reason.min' => 'Alasan pengisian susulan minimal 10 karakter agar dapat ditinjau pembimbing.',
            'photo_file.image' => 'Lampiran foto dokumentasi harus berupa file gambar (JPG, PNG, atau WebP).',
            'photo_file.mimes' => 'Format foto dokumentasi yang didukung: JPG, JPEG, PNG, atau WebP.',
            'photo_file.max' => 'Ukuran foto dokumentasi maksimal 3 MB.',
        ]);
    }
}

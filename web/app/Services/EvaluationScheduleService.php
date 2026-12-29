<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\InternProfile;
use App\Models\MonthlyEvaluation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class EvaluationScheduleService
{
    public const OPEN_DAYS_BEFORE_PERIOD_END = 7;

    public const MIN_TAIL_DAYS = 14;

    /**
     * Hitung seluruh siklus evaluasi bulanan berbasis tanggal masuk (anniversary cycle).
     *
     * Aturan:
     * - Bulan ke-N dihitung dari start_date menggunakan addMonthsNoOverflow() (aman untuk tanggal 29/30/31).
     * - Jika sisa hari di akhir magang < 14 hari (dan sudah ada >= 1 periode), sisa digabung ke periode terakhir.
     * - Jendela isi dibuka mulai H-7 sebelum period_end; lewat period_end ditandai OVERDUE namun tetap dapat diisi.
     *
     * @return Collection<int, array{
     *     period_number: int,
     *     label: string,
     *     period_start: Carbon,
     *     period_end: Carbon,
     *     opens_at: Carbon,
     *     status: string,
     *     can_submit: bool,
     *     evaluation: ?MonthlyEvaluation
     * }>
     */
    public static function periodsFor(InternProfile $intern, ?Carbon $asOf = null): Collection
    {
        if (! $intern->start_date || ! $intern->end_date) {
            return collect();
        }

        $start = $intern->start_date->copy()->startOfDay();
        $end = $intern->end_date->copy()->startOfDay();
        if ($end->lt($start)) {
            return collect();
        }

        $today = ($asOf ?? today())->copy()->startOfDay();
        $existing = $intern->relationLoaded('monthlyEvaluations')
            ? $intern->monthlyEvaluations->keyBy('period_number')
            : $intern->monthlyEvaluations()->with(['scores', 'mentor.user'])->get()->keyBy('period_number');

        $policies = AppSetting::internshipPolicies();
        $openDaysBeforeEnd = $policies['evaluation_open_days'];
        $minTailDays = $policies['evaluation_min_tail_days'];

        $rawPeriods = [];
        $n = 1;
        $cursor = $start->copy();

        while ($cursor->lte($end) && $n <= 36) {
            $nextStart = $start->copy()->addMonthsNoOverflow($n);
            $pEnd = $nextStart->copy()->subDay();

            if ($pEnd->gte($end)) {
                $pEnd = $end->copy();
            } else {
                // Cek sisa hari setelah pEnd: jika < minTailDays, gabungkan ke periode ini
                $tailStart = $pEnd->copy()->addDay();
                $tailDays = (int) $tailStart->diffInDays($end) + 1;
                if ($tailDays < $minTailDays) {
                    $pEnd = $end->copy();
                }
            }

            $rawPeriods[] = [
                'period_number' => $n,
                'period_start' => $cursor->copy(),
                'period_end' => $pEnd->copy(),
            ];

            if ($pEnd->gte($end)) {
                break;
            }

            $cursor = $pEnd->copy()->addDay();
            $n++;
        }

        return collect($rawPeriods)->map(function (array $slot) use ($existing, $today, $openDaysBeforeEnd): array {
            /** @var ?MonthlyEvaluation $eval */
            $eval = $existing->get($slot['period_number']);
            $pStart = $slot['period_start'];
            $pEnd = $slot['period_end'];
            $opensAt = $pEnd->copy()->subDays($openDaysBeforeEnd);
            if ($opensAt->lt($pStart)) {
                $opensAt = $pStart->copy();
            }

            if ($eval !== null) {
                $status = 'COMPLETED';
            } elseif ($today->gt($pEnd)) {
                $status = 'OVERDUE';
            } elseif ($today->gte($opensAt)) {
                $status = 'OPEN';
            } else {
                $status = 'UPCOMING';
            }

            return [
                'period_number' => $slot['period_number'],
                'label' => 'Bulan '.$slot['period_number'],
                'period_start' => $pStart,
                'period_end' => $pEnd,
                'opens_at' => $opensAt,
                'status' => $status,
                'can_submit' => $status !== 'UPCOMING',
                'evaluation' => $eval,
            ];
        });
    }

    /**
     * Hitung cepat jumlah periode evaluasi yang sudah jatuh tempo (OPEN / OVERDUE)
     * tanpa mengalokasikan ribuan objek Carbon — 100% setara dengan summaryFor()['due'].
     *
     * @param  array<int, true>  $completedPeriods  Map period_number => true
     */
    public static function countDueFast(
        ?string $startYmd,
        ?string $endYmd,
        array $completedPeriods = [],
        ?int $todayDayNum = null,
        ?int $openDaysBeforeEnd = null,
        ?int $minTailDays = null,
    ): int {
        if (! $startYmd || ! $endYmd) {
            return 0;
        }

        if ($openDaysBeforeEnd === null || $minTailDays === null) {
            $policies = AppSetting::internshipPolicies();
            $openDaysBeforeEnd ??= $policies['evaluation_open_days'];
            $minTailDays ??= $policies['evaluation_min_tail_days'];
        }

        $sParts = explode('-', substr($startYmd, 0, 10));
        $eParts = explode('-', substr($endYmd, 0, 10));
        if (count($sParts) !== 3 || count($eParts) !== 3) {
            return 0;
        }

        $sy = (int) $sParts[0];
        $sm = (int) $sParts[1];
        $sd = (int) $sParts[2];
        $ey = (int) $eParts[0];
        $em = (int) $eParts[1];
        $ed = (int) $eParts[2];

        $startDay = (int) floor(gmmktime(0, 0, 0, $sm, $sd, $sy) / 86400);
        $endDay = (int) floor(gmmktime(0, 0, 0, $em, $ed, $ey) / 86400);
        if ($endDay < $startDay) {
            return 0;
        }

        if ($todayDayNum === null) {
            $t = today();
            $todayDayNum = (int) floor(gmmktime(0, 0, 0, $t->month, $t->day, $t->year) / 86400);
        }

        $due = 0;
        $cursor = $startDay;
        $n = 1;

        while ($cursor <= $endDay && $n <= 36) {
            // addMonthsNoOverflow($n) dari ($sy, $sm, $sd)
            $totalMonths = ($sm - 1) + $n;
            $ny = $sy + intdiv($totalMonths, 12);
            $nm = ($totalMonths % 12) + 1;
            $maxDay = (int) gmdate('t', gmmktime(0, 0, 0, $nm, 1, $ny));
            $nd = min($sd, $maxDay);

            $nextStartDay = (int) floor(gmmktime(0, 0, 0, $nm, $nd, $ny) / 86400);
            $pEnd = $nextStartDay - 1;

            if ($pEnd >= $endDay) {
                $pEnd = $endDay;
            } else {
                $tailDays = ($endDay - ($pEnd + 1)) + 1;
                if ($tailDays < $minTailDays) {
                    $pEnd = $endDay;
                }
            }

            $opensAt = max($cursor, $pEnd - $openDaysBeforeEnd);
            if (! isset($completedPeriods[$n]) && $todayDayNum >= $opensAt) {
                $due++;
            }

            if ($pEnd >= $endDay) {
                break;
            }

            $cursor = $pEnd + 1;
            $n++;
        }

        return $due;
    }

    /** Ringkasan cepat progres evaluasi bulanan seorang peserta. */
    public static function summaryFor(InternProfile $intern, ?Carbon $asOf = null): array
    {
        $periods = self::periodsFor($intern, $asOf);
        $completed = $periods->where('status', 'COMPLETED');
        $due = $periods->whereIn('status', ['OPEN', 'OVERDUE']);
        $overdue = $periods->where('status', 'OVERDUE');
        $avg = $completed->isNotEmpty()
            ? round((float) $completed->avg(fn ($p) => $p['evaluation']->score_avg), 2)
            : null;

        return [
            'total' => $periods->count(),
            'completed' => $completed->count(),
            'due' => $due->count(),
            'overdue' => $overdue->count(),
            'next_due' => $due->first(),
            'avg' => $avg,
            'periods' => $periods,
        ];
    }
}

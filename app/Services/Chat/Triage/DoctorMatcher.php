<?php

namespace App\Services\Chat\Triage;

use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class DoctorMatcher
{
    /**
     * @param array<int, int> $specializationIds
     * @param array<int, float> $symptomMatchScores key=specialization_id
    * @return array<int, array{doctor_id:int, name:string, specialty:string|null, hospital:string|null, schedules:array<int, array{day_of_week:int, start_time:string, end_time:string, max_patients:int}>, match_score:float, queue_length:int, final_score:float, status:string|null, available_today:bool, today_capacity:int, next_available_day:int|null}>
     */
    public function recommend(array $specializationIds, array $symptomMatchScores): array
    {
        $today = CarbonImmutable::today();

        $query = Doctor::query()
            ->with([
                'specialization:id,name',
                'hospital:id,name',
                'schedules' => function ($q) {
                    $q->where('is_active', true)
                        ->orderBy('day_of_week')
                        ->orderBy('start_time');
                },
            ])
            ;

        if (! empty($specializationIds)) {
            $query->whereIn('specialization_id', $specializationIds);
        }

        $query->withCount([
            'appointments as queue_length' => function (Builder $q) use ($today) {
                $q->whereIn('status', ['pending', 'approved', 'arrived', 'waiting'])
                    ->whereDate('appointment_date', '=', $today);
            },
        ]);

        $doctors = $query
            ->orderBy('queue_length')
            ->get();

        $ranked = [];
        foreach ($doctors as $doctor) {
            $activeSchedules = $doctor->schedules
                ->where('is_active', true)
                ->values();

            // If a doctor has no active schedules at all, treat as unavailable.
            if ($activeSchedules->isEmpty()) {
                continue;
            }

            $capacityToday = (int) $doctor->schedules
                ->where('is_active', true)
                ->where('day_of_week', $today->dayOfWeek)
                ->sum('max_patients');

            $specId = (int) ($doctor->specialization_id ?? 0);
            $matchScore = (float) ($symptomMatchScores[$specId] ?? 0.05);
            $queueLength = (int) ($doctor->queue_length ?? 0);

            $availableToday = $capacityToday > 0 && $queueLength < $capacityToday;

            // If not available today, still include the doctor if they have any schedule this week.
            $nextAvailableDay = $availableToday
                ? $today->dayOfWeek
                : $this->computeNextAvailableDay($activeSchedules->pluck('day_of_week')->all(), $today->dayOfWeek);

            $status = (string) ($doctor->status ?? '');
            $statusWeight = $status === 'IN' ? 0.10 : 0.00;
            $availabilityWeight = $availableToday ? 0.15 : 0.00;
            $queuePenalty = 0.02 * $queueLength;

            $finalScore = $matchScore + $statusWeight + $availabilityWeight - $queuePenalty;

            $ranked[] = [
                'doctor_id' => $doctor->id,
                'name' => trim($doctor->first_name . ' ' . $doctor->last_name),
                'specialty' => $doctor->specialization?->name,
                'hospital' => $doctor->hospital?->name,
                'schedules' => $doctor->schedules
                    ->where('is_active', true)
                    ->map(fn ($s) => [
                        'day_of_week' => (int) $s->day_of_week,
                        'start_time' => (string) $s->start_time,
                        'end_time' => (string) $s->end_time,
                        'max_patients' => (int) $s->max_patients,
                    ])
                    ->values()
                    ->all(),
                'match_score' => round($matchScore, 4),
                'queue_length' => $queueLength,
                'final_score' => round($finalScore, 4),
                'status' => $status,
                'available_today' => $availableToday,
                'today_capacity' => $capacityToday,
                'next_available_day' => is_null($nextAvailableDay) ? null : (int) $nextAvailableDay,
            ];
        }

        usort($ranked, function ($a, $b) {
            // Always show doctors available today first.
            if (($a['available_today'] ?? false) !== ($b['available_today'] ?? false)) {
                return ($b['available_today'] ?? false) <=> ($a['available_today'] ?? false);
            }

            return ($b['final_score'] ?? 0) <=> ($a['final_score'] ?? 0);
        });

        return $ranked;
    }

    /**
     * @param array<int, int|string> $days
     */
    private function computeNextAvailableDay(array $days, int $todayDow): ?int
    {
        $unique = array_values(array_unique(array_map('intval', $days)));
        $unique = array_values(array_filter($unique, fn ($d) => $d >= 0 && $d <= 6));

        if (empty($unique)) {
            return null;
        }

        // Find the soonest scheduled day from today (exclusive). If none, wrap.
        $bestDay = null;
        $bestDelta = null;

        foreach ($unique as $d) {
            $delta = ($d - $todayDow + 7) % 7;
            if ($delta === 0) {
                continue;
            }

            if (is_null($bestDelta) || $delta < $bestDelta) {
                $bestDelta = $delta;
                $bestDay = $d;
            }
        }

        // If a doctor only has schedules on the same day-of-week, return that.
        if (is_null($bestDay) && in_array($todayDow, $unique, true)) {
            return $todayDow;
        }

        return $bestDay;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Notification;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const APPOINTMENT_STATUSES = ['pending', 'approved', 'arrived', 'completed', 'cancelled'];

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:super_admin|admin|doctor']);
    }

    /**
     * GET /api/dashboard/stats
     *
     * Admins/super_admins receive system-wide counts (doctors, patients, all appointments).
     * Doctors receive only their own appointment breakdown.
     */
    public function stats(Request $request): JsonResponse
    {
        $user    = $request->user();
        $isAdmin = $user->hasRole(['super_admin', 'admin']);

        $stats = [];

        if ($isAdmin) {
            $doctorCounts = Doctor::query()
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get();

            $stats['doctors'] = [
                'total' => (int) $doctorCounts->sum('count'),
                'in'    => (int) ($doctorCounts->firstWhere('status', 'IN')?->count ?? 0),
                'out'   => (int) ($doctorCounts->firstWhere('status', 'OUT')?->count ?? 0),
            ];

            $stats['patients'] = [
                'total' => Patient::query()->count(),
            ];

            $aptQuery = Appointment::query();
        } else {
            $doctor   = Doctor::query()->where('user_id', $user->id)->first();
            $aptQuery = $doctor
                ? Appointment::query()->where('doctor_id', $doctor->id)
                : Appointment::query()->whereRaw('1 = 0');
        }

        $aptCounts = (clone $aptQuery)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $stats['appointments'] = array_merge(
            ['total' => (int) $aptCounts->sum()],
            collect(self::APPOINTMENT_STATUSES)
                ->mapWithKeys(fn ($s) => [$s => (int) ($aptCounts[$s] ?? 0)])
                ->all(),
        );

        return response()->json(['data' => $stats]);
    }

    /**
     * GET /api/dashboard/appointments/monthly
     *
     * Returns per-day appointment counts broken down by status for a given month.
     * Admins see all appointments; doctors see only their own.
     *
     * Query params: year (required), month (required, 1–12)
     */
    public function monthlyAppointments(Request $request): JsonResponse
    {
        $request->validate([
            'year'  => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $year    = (int) $request->query('year');
        $month   = (int) $request->query('month');
        $user    = $request->user();
        $isAdmin = $user->hasRole(['super_admin', 'admin']);

        $query = Appointment::query()
            ->whereYear('appointment_date', $year)
            ->whereMonth('appointment_date', $month)
            ->selectRaw('EXTRACT(DAY FROM appointment_date)::integer AS day, status, COUNT(*) AS cnt')
            ->groupByRaw('EXTRACT(DAY FROM appointment_date), status');

        if (! $isAdmin) {
            $doctor = Doctor::query()->where('user_id', $user->id)->first();

            if (! $doctor) {
                return response()->json($this->buildEmptyMonth($year, $month));
            }

            $query->where('doctor_id', $doctor->id);
        }

        $rows  = $query->get();
        $byDay = [];

        foreach ($rows as $row) {
            $byDay[(int) $row->day][$row->status] = (int) $row->cnt;
        }

        $daysInMonth = Carbon::create($year, $month)->daysInMonth;
        $days        = [];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $entry = ['day' => $d, 'total' => 0];
            foreach (self::APPOINTMENT_STATUSES as $s) {
                $entry[$s]      = $byDay[$d][$s] ?? 0;
                $entry['total'] += $entry[$s];
            }
            $days[] = $entry;
        }

        return response()->json(['year' => $year, 'month' => $month, 'days' => $days]);
    }

    /**
     * GET /api/dashboard/notifications
     *
     * Returns paginated notifications visible to the authenticated user:
     * - Notifications addressed to their user ID directly, OR
     * - Broadcasts targeted at any of their roles.
     *
     * Query params: per_page (default 15, max 100), unread (boolean)
     */
    public function notifications(Request $request): JsonResponse
    {
        $user    = $request->user();
        $perPage = min((int) $request->query('per_page', 15), 100);
        $roles   = $user->getRoleNames()->all();

        $query = Notification::query()
            ->where(function ($q) use ($user, $roles) {
                $q->where('recipient_user_id', $user->id)
                    ->orWhere(function ($q2) use ($roles) {
                        $q2->whereNull('recipient_user_id')
                            ->whereIn('recipient_role', $roles);
                    });
            })
            ->orderByDesc('created_at');

        if ($request->boolean('unread')) {
            $query->whereNull('read_at');
        }

        $unreadCount = Notification::query()
            ->whereNull('read_at')
            ->where(function ($q) use ($user, $roles) {
                $q->where('recipient_user_id', $user->id)
                    ->orWhere(function ($q2) use ($roles) {
                        $q2->whereNull('recipient_user_id')
                            ->whereIn('recipient_role', $roles);
                    });
            })
            ->count();

        $paginated = $query->paginate($perPage);

        $paginated->getCollection()->transform(fn (Notification $n) => [
            'id'             => $n->id,
            'title'          => $n->title,
            'body'           => $n->body,
            'type'           => $n->type,
            'appointment_id' => $n->appointment_id,
            'is_read'        => $n->read_at !== null,
            'created_at'     => $n->created_at,
        ]);

        return response()->json(array_merge(
            $paginated->toArray(),
            ['unread_count' => $unreadCount],
        ));
    }

    /**
     * PUT /api/dashboard/notifications/mark-all-read
     *
     * Marks all unread notifications visible to the authenticated user as read.
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user  = $request->user();
        $roles = $user->getRoleNames()->all();

        Notification::query()
            ->whereNull('read_at')
            ->where(function ($q) use ($user, $roles) {
                $q->where('recipient_user_id', $user->id)
                    ->orWhere(function ($q2) use ($roles) {
                        $q2->whereNull('recipient_user_id')
                            ->whereIn('recipient_role', $roles);
                    });
            })
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function buildEmptyMonth(int $year, int $month): array
    {
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        $days = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $entry = ['day' => $d, 'total' => 0];
            foreach (self::APPOINTMENT_STATUSES as $s) {
                $entry[$s] = 0;
            }
            $days[] = $entry;
        }

        return ['year' => $year, 'month' => $month, 'days' => $days];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doctors\DoctorUpsertRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:doctors.view'])->only(['index', 'show', 'available']);
        $this->middleware(['auth:sanctum', 'permission:doctors.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:doctors.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:doctors.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search = (string) $request->query('q', '');

        $query = Doctor::query()
            ->with(['hospital', 'office', 'specialization'])
            ->orderBy('last_name')
            ->orderBy('first_name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        foreach (['hospital_id', 'office_id', 'specialization_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, (int) $request->query($filter));
            }
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * GET /api/doctors/available
     *
     * Returns doctors who have remaining capacity on a given date (default: today)
     * based on active schedules and queued appointments.
     *
     * Supported query params:
     *   date              – YYYY-MM-DD (optional; default today)
     *   per_page          – integer (default 15, max 100)
     *   q                 – optional search: first_name/last_name/code
     *   hospital_id       – optional int
     *   office_id         – optional int
     *   specialization_id – optional int
     */
    public function available(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search = (string) $request->query('q', '');

        $dateParam = (string) $request->query('date', '');
        if ($dateParam === '') {
            $date = CarbonImmutable::today();
        } else {
            try {
                $date = CarbonImmutable::parse($dateParam);
            } catch (\Throwable) {
                return response()->json(['message' => 'Invalid date. Expected YYYY-MM-DD.'], 422);
            }
        }

        $dayOfWeek = (int) $date->dayOfWeek;
        $dateString = $date->toDateString();

        $capacityByDoctor = DoctorSchedule::query()
            ->select('doctor_id')
            ->selectRaw('SUM(max_patients) as capacity')
            ->where('is_active', true)
            ->where('day_of_week', $dayOfWeek)
            ->groupBy('doctor_id');

        // Count queued appointments on the selected date.
        $queueByDoctor = Appointment::query()
            ->select('doctor_id')
            ->selectRaw('COUNT(*) as queue_length')
            ->whereDate('appointment_date', '=', $dateString)
            ->whereIn('status', ['pending', 'approved', 'arrived', 'waiting'])
            ->groupBy('doctor_id');

        $query = Doctor::query()
            ->select('doctors.*')
            ->leftJoinSub($capacityByDoctor, 'cap', function ($join) {
                $join->on('cap.doctor_id', '=', 'doctors.id');
            })
            ->leftJoinSub($queueByDoctor, 'q', function ($join) {
                $join->on('q.doctor_id', '=', 'doctors.id');
            })
            ->addSelect(DB::raw('COALESCE(cap.capacity, 0) as capacity'))
            ->addSelect(DB::raw('COALESCE(q.queue_length, 0) as queue_length'))
            ->with(['hospital', 'office', 'specialization'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            // Must have schedules that day and remaining capacity.
            ->whereRaw('COALESCE(cap.capacity, 0) > 0')
            ->whereRaw('COALESCE(cap.capacity, 0) > COALESCE(q.queue_length, 0)');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        foreach (['hospital_id', 'office_id', 'specialization_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, (int) $request->query($filter));
            }
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(DoctorUpsertRequest $request): JsonResponse
    {
        $doctor = Doctor::query()->create($request->validated());

        return response()->json(['data' => $doctor->load(['hospital', 'office', 'specialization'])], 201);
    }

    public function show(Doctor $doctor): JsonResponse
    {
        return response()->json(['data' => $doctor->load(['hospital', 'office', 'specialization', 'schedules'])]);
    }

    public function update(DoctorUpsertRequest $request, Doctor $doctor): JsonResponse
    {
        $doctor->update($request->validated());

        return response()->json(['data' => $doctor->fresh()->load(['hospital', 'office', 'specialization', 'schedules'])]);
    }

    public function destroy(Doctor $doctor): JsonResponse
    {
        $doctor->delete();

        return response()->json([], 204);
    }
}

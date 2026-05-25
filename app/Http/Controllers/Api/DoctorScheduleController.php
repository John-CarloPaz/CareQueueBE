<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedules\DoctorScheduleUpsertRequest;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorScheduleController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:schedules.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:schedules.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:schedules.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:schedules.delete'])->only(['destroy']);
    }

    public function index(Request $request, Doctor $doctor): JsonResponse
    {
        $query = $doctor->schedules()
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ;

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $schedules = $query->get();

        return response()->json(['data' => $schedules]);
    }

    public function store(DoctorScheduleUpsertRequest $request, Doctor $doctor): JsonResponse
    {
        $schedule = $doctor->schedules()->create($request->validated());

        return response()->json(['data' => $schedule], 201);
    }

    public function show(Doctor $doctor, DoctorSchedule $schedule): JsonResponse
    {
        abort_if($schedule->doctor_id !== $doctor->id, 404);

        return response()->json(['data' => $schedule]);
    }

    public function update(DoctorScheduleUpsertRequest $request, Doctor $doctor, DoctorSchedule $schedule): JsonResponse
    {
        abort_if($schedule->doctor_id !== $doctor->id, 404);

        $schedule->update($request->validated());

        return response()->json(['data' => $schedule->fresh()]);
    }

    public function destroy(Doctor $doctor, DoctorSchedule $schedule): JsonResponse
    {
        abort_if($schedule->doctor_id !== $doctor->id, 404);

        $schedule->delete();

        return response()->json([], 204);
    }
}

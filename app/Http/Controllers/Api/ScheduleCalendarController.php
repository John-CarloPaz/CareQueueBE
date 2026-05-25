<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DoctorSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleCalendarController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:schedules.view']);
    }

    public function index(Request $request): JsonResponse
    {
        $query = DoctorSchedule::query()
            ->with(['doctor' => fn($q) => $q->with(['specialization', 'hospital'])])
            ->orderBy('day_of_week')
            ->orderBy('start_time');

        if ($request->filled('hospital_id')) {
            $query->whereHas('doctor', fn($q) => $q->where('hospital_id', (int) $request->query('hospital_id')));
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', (int) $request->query('doctor_id'));
        }

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', (int) $request->query('day_of_week'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json(['data' => $query->get()]);
    }
}

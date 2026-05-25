<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Prescriptions\PrescriptionUpsertRequest;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:prescriptions.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:prescriptions.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:prescriptions.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min((int) $request->query('per_page', 15), 100);

        $query = Prescription::query()
            ->with(['patient', 'doctor', 'appointment'])
            ->orderByDesc('prescribed_date');

        $allowedFilters = ['patient_id', 'appointment_id', 'doctor_id'];

        if ($this->isPatientUser($user)) {
            $patientId = $this->resolvePatientIdForUser($user);
            abort_if(! $patientId, 403, 'Patient profile not found.');

            // Patients may only list their own prescriptions.
            $query->where('patient_id', $patientId);
            $allowedFilters = ['appointment_id', 'doctor_id'];
        } else {
            abort_if(! $user?->can('prescriptions.view'), 403, 'Forbidden.');
        }

        foreach ($allowedFilters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, (int) $request->query($filter));
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('prescribed_date', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('prescribed_date', '<=', (string) $request->query('date_to'));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', $search)
                  ->orWhere('diagnosis', 'like', $search);
            });
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(PrescriptionUpsertRequest $request): JsonResponse
    {
        $prescription = Prescription::query()->create($request->validated());

        return response()->json(['data' => $prescription->load(['patient', 'doctor', 'appointment'])], 201);
    }

    public function show(Prescription $prescription): JsonResponse
    {
        $this->authorizeRead($prescription, request());

        return response()->json(['data' => $prescription->load(['patient', 'doctor', 'appointment'])]);
    }

    public function update(PrescriptionUpsertRequest $request, Prescription $prescription): JsonResponse
    {
        $prescription->update($request->validated());

        return response()->json(['data' => $prescription->fresh()->load(['patient', 'doctor', 'appointment'])]);
    }

    public function destroy(Prescription $prescription): JsonResponse
    {
        $prescription->delete();

        return response()->json([], 204);
    }

    private function authorizeRead(Prescription $prescription, Request $request): void
    {
        $user = $request->user();

        if ($this->isPatientUser($user)) {
            $patientId = $this->resolvePatientIdForUser($user);
            abort_if(! $patientId, 403, 'Patient profile not found.');

            abort_if((int) $prescription->patient_id !== (int) $patientId, 403, 'Forbidden.');
            return;
        }

        abort_if(! $user?->can('prescriptions.view'), 403, 'Forbidden.');
    }

    private function isPatientUser($user): bool
    {
        if (! $user) {
            return false;
        }

        try {
            if (method_exists($user, 'hasRole') && $user->hasRole('patient')) {
                return true;
            }
        } catch (\Throwable) {
            // Fall back to the legacy role column.
        }

        return ($user->role ?? null) === 'patient';
    }

    private function resolvePatientIdForUser($user): ?int
    {
        if (! $user) {
            return null;
        }

        $patientId = $user->patient?->id;
        if (! empty($patientId)) {
            return (int) $patientId;
        }

        return Patient::query()->where('user_id', $user->id)->value('id');
    }
}

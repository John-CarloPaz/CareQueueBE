<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Appointments\AppointmentStoreRequest;
use App\Http\Requests\Appointments\AppointmentUpdateStatusRequest;
use App\Http\Requests\Appointments\AppointmentUpsertRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:appointments.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:appointments.edit'])->only(['update', 'updateStatus']);
        $this->middleware(['auth:sanctum', 'permission:appointments.delete'])->only(['destroy']);
    }

    /**
     * GET /api/appointments
     *
     * Returns a plain array (not paginated) so the frontend can do local
     * filtering and queue-number computation without offset math.
     *
     * Supported query params:
     *   doctor_id  – integer FK
     *   date       – YYYY-MM-DD
     *   status     – pending|approved|arrived|cancelled|completed
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Appointment::query()
            ->with(['patient', 'doctor'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time');

        if ($this->isPatientUser($user)) {
            $patientId = $this->resolvePatientIdForUser($user);
            abort_if(! $patientId, 403, 'Patient profile not found.');

            // Patients may only list their own appointments.
            $query->where('patient_id', $patientId);
        } else {
            abort_if(! $user?->can('appointments.view'), 403, 'Forbidden.');
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', (int) $request->query('doctor_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', (string) $request->query('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        // Hard cap at 500 to prevent unbounded payloads. Always pass ?date in
        // production to keep responses small.
        $appointments = $query->limit(500)->get();

        return response()->json(
            $appointments->map(fn(Appointment $a) => (new AppointmentResource($a))->resolve())
        );
    }

    /**
     * POST /api/appointments
     *
     * Books a new appointment.
     * - If patient_id is provided  → links to an existing patient record.
     * - If patient_id is null       → auto-creates a new Patient from the
     *   submitted demographic fields.
     */
    public function store(AppointmentStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $appointment = DB::transaction(function () use ($data) {
            if (! empty($data['patient_id'])) {
                $patient      = Patient::findOrFail((int) $data['patient_id']);
                $patient_type = $data['patient_type'] ?? 'existing';

                // If age was supplied and the record is missing it, fill it.
                if (is_null($patient->age) && array_key_exists('age', $data) && ! is_null($data['age'])) {
                    $patient->update(['age' => (int) $data['age']]);
                }
            } else {
                $patient = Patient::create([
                    'first_name'     => $data['first_name'],
                    'last_name'      => $data['last_name'],
                    'middle_name'    => $data['middle_name'] ?? null,
                    'name_extension' => $data['name_extension'] ?? null,
                    'gender'         => $data['gender'] ?? null,
                    'date_of_birth'  => $data['date_of_birth'] ?? null,
                    'age'            => $data['age'] ?? null,
                    'religion'       => $data['religion'] ?? null,
                    'landline'       => $data['landline'] ?? null,
                    'mobile'         => $data['mobile'] ?? null,
                    'email'          => $data['email'] ?? null,
                ]);
                $patient_type = 'new';
            }

            return Appointment::create([
                'patient_id'       => $patient->id,
                'patient_type'     => $patient_type,
                'doctor_id'        => $data['doctor_id'],
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
                'status'           => 'pending',
                'condition_notes'  => $data['condition_notes'] ?? null,
                'note'             => $data['note'] ?? null,
                'guardian_mobile'  => $data['guardian_mobile'] ?? null,
                'guardian_email'   => $data['guardian_email'] ?? null,
            ]);
        });

        $appointment->load(['patient', 'doctor']);

        $payload = ['data' => (new AppointmentResource($appointment))->resolve()];

        $patient = $appointment->patient;
        $age = $patient?->age;
        if (is_null($age) && $patient?->date_of_birth) {
            try {
                $age = CarbonImmutable::parse($patient->date_of_birth)->age;
            } catch (\Throwable) {
                $age = null;
            }
        }

        if (! is_null($age) && $age < 18) {
            $payload['message'] = 'Patients under 18 must be accompanied by a guardian on the day of the appointment.';
        }

        return response()->json($payload, 201);
    }

    /**
     * GET /api/appointments/{id}
     */
    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorizeRead($appointment, request());

        $appointment->load(['patient', 'doctor', 'prescriptions']);

        return response()->json(
            ['data' => (new AppointmentResource($appointment))->resolve()]
        );
    }

    /**
     * PUT /api/appointments/{id}
     *
     * Updates editable appointment fields (schedule, notes, doctor).
     * Status changes go through updateStatus() instead.
     */
    public function update(AppointmentUpsertRequest $request, Appointment $appointment): JsonResponse
    {
        $appointment->update($request->validated());
        $appointment->load(['patient', 'doctor']);

        return response()->json(
            ['data' => (new AppointmentResource($appointment))->resolve()]
        );
    }

    /**
     * PUT /api/appointments/{id}/status
     *
     * Enforces role-based status transition rules:
     *
     *   pending  → approved   : admin / super_admin
     *   pending  → cancelled  : admin / super_admin
     *   approved → arrived    : admin / super_admin / doctor
     *   approved → cancelled  : admin / super_admin / doctor
     *   arrived  → completed  : doctor / super_admin
     */
    public function updateStatus(AppointmentUpdateStatusRequest $request, Appointment $appointment): JsonResponse
    {
        $user      = $request->user();
        $newStatus = $request->validated()['status'];
        $current   = $appointment->status;

        $allowed = $this->allowedTransitions($current, $user);

        if (! in_array($newStatus, $allowed, true)) {
            return response()->json([
                'message' => "Invalid status transition from '{$current}' to '{$newStatus}'.",
            ], 422);
        }

        $appointment->update(['status' => $newStatus]);

        $refreshed = $appointment->fresh();

        return response()->json([
            'data' => [
                'id'         => $appointment->id,
                'status'     => $refreshed->status,
                'updated_at' => $refreshed->updated_at,
            ],
        ]);
    }

    /**
     * DELETE /api/appointments/{id}
     */
    public function destroy(Appointment $appointment): JsonResponse
    {
        $appointment->delete();

        return response()->json([], 204);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Returns the list of statuses the authenticated user may transition to
     * from the given current status.
     *
     * Transition map:  [from => [to => [allowed roles]]]
     */
    private function allowedTransitions(string $from, $user): array
    {
        $map = [
            'pending' => [
                'approved'  => ['admin', 'super_admin'],
                'cancelled' => ['admin', 'super_admin'],
            ],
            'approved' => [
                'arrived'   => ['admin', 'super_admin', 'doctor'],
                'cancelled' => ['admin', 'super_admin', 'doctor'],
            ],
            'arrived' => [
                'completed' => ['doctor', 'super_admin'],
            ],
        ];

        $allowed = [];

        foreach ($map[$from] ?? [] as $toStatus => $roles) {
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    $allowed[] = $toStatus;
                    break;
                }
            }
        }

        return $allowed;
    }

    private function authorizeRead(Appointment $appointment, Request $request): void
    {
        $user = $request->user();

        if ($this->isPatientUser($user)) {
            $patientId = $this->resolvePatientIdForUser($user);
            abort_if(! $patientId, 403, 'Patient profile not found.');

            abort_if((int) $appointment->patient_id !== (int) $patientId, 403, 'Forbidden.');
            return;
        }

        abort_if(! $user?->can('appointments.view'), 403, 'Forbidden.');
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

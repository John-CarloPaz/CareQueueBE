<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\PatientUpsertRequest;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:patients.view'])->only(['index', 'show', 'search']);
        $this->middleware(['auth:sanctum', 'permission:patients.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:patients.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:patients.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search = (string) $request->query('q', '');

        $query = Patient::query()->with('user')->orderBy('last_name')->orderBy('first_name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(PatientUpsertRequest $request): JsonResponse
    {
        $patient = Patient::query()->create($request->validated());

        return response()->json(['data' => $patient->load('user')], 201);
    }

    public function show(Patient $patient): JsonResponse
    {
        return response()->json(['data' => $patient->load(['user', 'appointments'])]);
    }

    public function update(PatientUpsertRequest $request, Patient $patient): JsonResponse
    {
        $patient->update($request->validated());

        return response()->json(['data' => $patient->fresh()->load(['user', 'appointments'])]);
    }

    public function destroy(Patient $patient): JsonResponse
    {
        $patient->delete();

        return response()->json([], 204);
    }

    /**
     * GET /api/patients/search?q=santos
     *
     * Returns a plain array (max 20) for the Book Appointment "look up
     * existing patient" panel. Searches first_name, last_name, and mobile.
     * Requires at least 2 characters to avoid full-table scans.
     */
    public function search(Request $request): JsonResponse
    {
        $q = Str::of((string) $request->query('q', ''))->trim()->toString();

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $patients = Patient::query()
            ->where(function ($query) use ($q) {
                $query->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(20)
            ->get([
                'id', 'first_name', 'last_name', 'middle_name',
                'name_extension', 'gender', 'date_of_birth', 'age',
                'religion', 'landline', 'mobile', 'email',
            ])
            ->map(fn(Patient $p) => [
                'id'             => $p->id,
                'first_name'     => $p->first_name,
                'last_name'      => $p->last_name,
                'middle_name'    => $p->middle_name,
                'name_extension' => $p->name_extension,
                'gender'         => $p->gender,
                'date_of_birth'  => $p->date_of_birth?->toDateString(),
                'age'            => $p->age,
                'religion'       => $p->religion,
                'landline'       => $p->landline,
                'mobile'         => $p->mobile,
                'email'          => $p->email,
            ]);

        return response()->json($patients);
    }
}

<?php

namespace App\Http\Controllers\Api\Catalogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\HospitalUpsertRequest;
use App\Models\Hospital;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HospitalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:hospitals.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:hospitals.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:hospitals.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:hospitals.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search  = (string) $request->query('q', '');

        $query = Hospital::query()->withCount('doctors')->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(HospitalUpsertRequest $request): JsonResponse
    {
        $hospital = Hospital::query()->create($request->validated());

        return response()->json(['data' => $hospital], 201);
    }

    public function show(Hospital $hospital): JsonResponse
    {
        return response()->json(['data' => $hospital->loadCount('doctors')]);
    }

    public function update(HospitalUpsertRequest $request, Hospital $hospital): JsonResponse
    {
        $hospital->update($request->validated());

        return response()->json(['data' => $hospital]);
    }

    public function destroy(Hospital $hospital): JsonResponse
    {
        $hospital->delete();

        return response()->json([], 204);
    }
}

<?php

namespace App\Http\Controllers\Api\Catalogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\SpecializationUpsertRequest;
use App\Models\Specialization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpecializationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:specializations.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:specializations.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:specializations.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:specializations.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search  = (string) $request->query('q', '');

        $query = Specialization::query()->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(SpecializationUpsertRequest $request): JsonResponse
    {
        $specialization = Specialization::query()->create($request->validated());

        return response()->json(['data' => $specialization], 201);
    }

    public function show(Specialization $specialization): JsonResponse
    {
        return response()->json(['data' => $specialization]);
    }

    public function update(SpecializationUpsertRequest $request, Specialization $specialization): JsonResponse
    {
        $specialization->update($request->validated());

        return response()->json(['data' => $specialization]);
    }

    public function destroy(Specialization $specialization): JsonResponse
    {
        $specialization->delete();

        return response()->json([], 204);
    }
}

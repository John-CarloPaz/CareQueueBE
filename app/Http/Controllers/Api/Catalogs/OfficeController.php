<?php

namespace App\Http\Controllers\Api\Catalogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\CatalogUpsertRequest;
use App\Models\Office;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfficeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:offices.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:offices.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:offices.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:offices.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search = (string) $request->query('q', '');

        $query = Office::query()->orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(CatalogUpsertRequest $request): JsonResponse
    {
        $office = Office::query()->create($request->validated());

        return response()->json(['data' => $office], 201);
    }

    public function show(Office $office): JsonResponse
    {
        return response()->json(['data' => $office]);
    }

    public function update(CatalogUpsertRequest $request, Office $office): JsonResponse
    {
        $office->update($request->validated());

        return response()->json(['data' => $office]);
    }

    public function destroy(Office $office): JsonResponse
    {
        $office->delete();

        return response()->json([], 204);
    }
}

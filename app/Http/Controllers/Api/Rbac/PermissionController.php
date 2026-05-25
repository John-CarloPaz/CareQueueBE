<?php

namespace App\Http\Controllers\Api\Rbac;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\PermissionUpsertRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    private const GUARD = 'sanctum';

    /**
     * @return array{id:int,name:string,guard_name:string,created_at:mixed,updated_at:mixed}
     */
    private function permissionPayload(Permission $permission): array
    {
        return [
            'id' => $permission->id,
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
            'created_at' => $permission->created_at,
            'updated_at' => $permission->updated_at,
        ];
    }

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:permissions.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:permissions.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:permissions.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:permissions.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 50), 200);
        $search = (string) $request->query('q', '');

        $query = Permission::query()->where('guard_name', self::GUARD)->orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $paginator = $query->paginate($perPage);
        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Permission $p) => $this->permissionPayload($p))
        );

        return response()->json($paginator);
    }

    public function store(PermissionUpsertRequest $request): JsonResponse
    {
        $permission = Permission::query()->create([
            'name' => $request->validated('name'),
            'guard_name' => self::GUARD,
        ]);

        return response()->json(['data' => $this->permissionPayload($permission)], 201);
    }

    public function show(Permission $permission): JsonResponse
    {
        abort_unless($permission->guard_name === self::GUARD, 404);

        return response()->json(['data' => $this->permissionPayload($permission)]);
    }

    public function update(PermissionUpsertRequest $request, Permission $permission): JsonResponse
    {
        abort_unless($permission->guard_name === self::GUARD, 404);

        $permission->update([
            'name' => $request->validated('name'),
        ]);

        return response()->json(['data' => $this->permissionPayload($permission->fresh())]);
    }

    public function destroy(Permission $permission): JsonResponse
    {
        abort_unless($permission->guard_name === self::GUARD, 404);

        $permission->delete();

        return response()->json([], 204);
    }
}

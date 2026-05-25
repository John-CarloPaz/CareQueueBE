<?php

namespace App\Http\Controllers\Api\Rbac;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\RoleUpsertRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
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

    /**
     * @return array{id:int,name:string,guard_name:string,created_at:mixed,updated_at:mixed,permissions?:array<int, array{id:int,name:string,guard_name:string,created_at:mixed,updated_at:mixed}>}
     */
    private function rolePayload(Role $role, bool $withPermissions = true): array
    {
        $payload = [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'created_at' => $role->created_at,
            'updated_at' => $role->updated_at,
        ];

        if ($withPermissions) {
            $payload['permissions'] = $role->permissions
                ->map(fn (Permission $p) => $this->permissionPayload($p))
                ->values()
                ->all();
        }

        return $payload;
    }

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:roles.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:roles.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:roles.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:roles.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search = (string) $request->query('q', '');

        $query = Role::query()->where('guard_name', self::GUARD)->orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $paginator = $query->paginate($perPage);
        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Role $role) => $this->rolePayload($role, withPermissions: false))
        );

        return response()->json($paginator);
    }

    public function store(RoleUpsertRequest $request): JsonResponse
    {
        $data = $request->validated();

        $role = Role::query()->create([
            'name' => $data['name'],
            'guard_name' => self::GUARD,
        ]);

        if (array_key_exists('permissions', $data)) {
            $permissions = Permission::query()
                ->where('guard_name', self::GUARD)
                ->whereIn('name', $data['permissions'] ?? [])
                ->get();

            $role->syncPermissions($permissions);
        }

        $role->load('permissions');

        return response()->json(['data' => $this->rolePayload($role)], 201);
    }

    public function show(Role $role): JsonResponse
    {
        abort_unless($role->guard_name === self::GUARD, 404);

        $role->load('permissions');

        return response()->json([
            'data' => $this->rolePayload($role),
        ]);
    }

    public function update(RoleUpsertRequest $request, Role $role): JsonResponse
    {
        abort_unless($role->guard_name === self::GUARD, 404);

        $data = $request->validated();

        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }

        if (array_key_exists('permissions', $data)) {
            $permissions = Permission::query()
                ->where('guard_name', self::GUARD)
                ->whereIn('name', $data['permissions'] ?? [])
                ->get();

            $role->syncPermissions($permissions);
        }

        $role = $role->fresh()->load('permissions');

        return response()->json(['data' => $this->rolePayload($role)]);
    }

    public function destroy(Role $role): JsonResponse
    {
        abort_unless($role->guard_name === self::GUARD, 404);

        $role->delete();

        return response()->json([], 204);
    }
}

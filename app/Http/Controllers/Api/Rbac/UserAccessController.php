<?php

namespace App\Http\Controllers\Api\Rbac;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\UserPermissionsSyncRequest;
use App\Http\Requests\Rbac\UserRolesSyncRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserAccessController extends Controller
{
    private const GUARD = 'sanctum';

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:users.edit_access']);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => $user,
                'roles' => $user->getRoleNames()->values()->all(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                'direct_permissions' => $user->getDirectPermissions()->pluck('name')->values()->all(),
            ],
        ]);
    }

    public function syncRoles(UserRolesSyncRequest $request, User $user): JsonResponse
    {
        $user->syncRoles($request->validated('roles'));

        return $this->show($user);
    }

    public function syncPermissions(UserPermissionsSyncRequest $request, User $user): JsonResponse
    {
        $user->syncPermissions($request->validated('permissions'));

        return $this->show($user);
    }
}

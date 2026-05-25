<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserStoreRequest;
use App\Http\Requests\Users\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private const GUARD = 'sanctum';

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:users.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:users.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:users.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:users.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $search = (string) $request->query('q', '');

        $query = User::query()->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(UserStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $role = (string) ($data['role'] ?? 'patient');
        if ($role === 'super_admin' && ! $request->user()?->hasRole('super_admin')) {
            abort(403, 'Only super_admin may create super_admin users.');
        }

        $user = User::query()->create([
            'role' => $role,
            'name' => $data['name'] ?? null,
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'mobile' => $data['mobile'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'password_hash' => Hash::make((string) $data['password']),
        ]);

        $user->syncRoles([$role], self::GUARD);

        return response()->json(['data' => $user->fresh()], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => $user]);
    }

    public function update(UserUpdateRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('role', $data)) {
            $role = (string) ($data['role'] ?? 'patient');
            if ($role === 'super_admin' && ! $request->user()?->hasRole('super_admin')) {
                abort(403, 'Only super_admin may promote a user to super_admin.');
            }

            $user->forceFill(['role' => $role]);
            $user->syncRoles([$role], self::GUARD);
        }

        if (array_key_exists('name', $data)) {
            $user->forceFill(['name' => $data['name']]);
        }

        if (array_key_exists('username', $data)) {
            $user->forceFill(['username' => $data['username']]);
        }

        if (array_key_exists('email', $data)) {
            $user->forceFill(['email' => $data['email']]);
        }

        if (array_key_exists('mobile', $data)) {
            $user->forceFill(['mobile' => $data['mobile']]);
        }

        if (array_key_exists('avatar_url', $data)) {
            $user->forceFill(['avatar_url' => $data['avatar_url']]);
        }

        if (array_key_exists('is_active', $data)) {
            $user->forceFill(['is_active' => (bool) $data['is_active']]);
        }

        if (! empty($data['password'] ?? null)) {
            $user->forceFill(['password_hash' => Hash::make((string) $data['password'])]);
        }

        $user->save();

        return response()->json(['data' => $user->fresh()]);
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json([], 204);
    }
}

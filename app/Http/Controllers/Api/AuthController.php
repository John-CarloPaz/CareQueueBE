<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $username = $this->generateUsername($data['email']);

        return DB::transaction(function () use ($data, $username) {
            $user = User::query()->create([
                'role'          => 'patient',
                'email'         => $data['email'],
                'mobile'        => $data['mobile'],
                'username'      => $username,
                'is_active'     => true,
                'password_hash' => Hash::make($data['password']),
            ]);

            $user->syncRoles(['patient']);

            $patient = Patient::query()->create([
                'user_id'       => $user->id,
                'first_name'    => $data['first_name'],
                'last_name'     => $data['last_name'],
                'mobile'        => $data['mobile'],
                'gender'        => $data['gender'],
                'date_of_birth' => $data['date_of_birth'],
            ]);

            $token = $user->createToken('api')->plainTextToken;

            return response()->json([
                'token'   => $token,
                'user'    => $user->fresh(),
                'patient' => $patient->fresh()->load('user'),
            ], 201);
        });
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $login = (string) $request->validated('login');
        $password = (string) $request->validated('password');

        $user = User::query()
            ->where('email', $login)
            ->orWhere('mobile', $login)
            ->orWhere('username', $login)
            ->first();

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if (! $user->password_hash || ! Hash::check($password, $user->password_hash)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function me(): JsonResponse
    {
        /** @var User|null $user */
        $user = request()->user();

        return response()->json([
            'user' => $user,
            'roles' => $user ? $user->getRoleNames()->values()->all() : [],
            'permissions' => $user ? $user->getAllPermissions()->pluck('name')->values()->all() : [],
            'direct_permissions' => $user ? $user->getDirectPermissions()->pluck('name')->values()->all() : [],
        ]);
    }

    public function logout(): JsonResponse
    {
        $user = request()->user();

        if ($user?->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    private function generateUsername(string $email): string
    {
        $base = Str::slug(Str::before($email, '@'), '');
        $username = $base;
        $counter = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base . $counter++;
        }

        return $username;
    }
}

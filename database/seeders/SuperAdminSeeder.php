<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $email = (string) env('CAREQUEUE_SUPERADMIN_EMAIL', 'superadmin@carequeue.local');
        $username = (string) env('CAREQUEUE_SUPERADMIN_USERNAME', 'superadmin');
        $password = (string) env('CAREQUEUE_SUPERADMIN_PASSWORD', 'ChangeMe123!');

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'role' => 'super_admin',
                'username' => $username,
                'name' => 'Super Admin',
                'password_hash' => Hash::make($password),
                'is_active' => true,
            ]
        );

        if ($user->role !== 'super_admin') {
            $user->forceFill(['role' => 'super_admin'])->save();
        }

        if (! $user->hasRole('super_admin')) {
            $user->assignRole('super_admin');
        }

        if (! $user->hasRole('super_admin', 'sanctum')) {
            $user->assignRole('super_admin', 'sanctum');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

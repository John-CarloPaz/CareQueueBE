<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guardName = 'sanctum';

        $crudResources = [
            'hospitals',
            'offices',
            'specializations',
            'doctors',
            'patients',
            'appointments',
            'prescriptions',
            'users',
            'notifications',
            'sms_blasts',
        ];

        $crudPermissions = [];
        foreach ($crudResources as $resource) {
            $crudPermissions[] = $resource . '.view';
            $crudPermissions[] = $resource . '.create';
            $crudPermissions[] = $resource . '.edit';
            $crudPermissions[] = $resource . '.delete';
        }

        $permissions = array_values(array_unique(array_merge($crudPermissions, [
            'view_dashboard',
            'view_schedule',
            'book_appointment',
            'view_appointments',
            'update_appt_status',
            'view_queue',
            'view_medical_records',
            'view_patient_profile',
            'print_records',
            'view_patients',
            'search_patients',
            'view_doctors',
            'edit_profile',
            'invite_admins',
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',
            'users.edit_access',
        ])));

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, $guardName);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'super_admin',
            'admin',
            'doctor',
            'patient',
        ];

        foreach ($roles as $roleName) {
            Role::findOrCreate($roleName, $guardName);
        }

        // By default keep roles minimally privileged; super_admin has everything.
        // Assign permissions to roles based on your product needs later.
        Role::findByName('doctor', $guardName)->givePermissionTo([
            'appointments.view',
            'appointments.create',
            'appointments.edit',
            'prescriptions.view',
            'prescriptions.create',
            'prescriptions.edit',
            'patients.view',
            'doctors.view',
            'view_dashboard',
            'view_schedule',
            'view_appointments',
            'update_appt_status',
            'edit_profile',
        ]);

        Role::findByName('admin', $guardName)->givePermissionTo([
            'invite_admins',
            'view_dashboard',
            'view_schedule',
            'book_appointment',
            'view_appointments',
            'update_appt_status',
            'view_queue',
            'view_patients',
            'view_doctors',
            'search_patients',
            'appointments.view',
            'appointments.create',
            'appointments.edit',
            'appointments.delete',
            'patients.view',
            'patients.create',
            'patients.edit',
            'doctors.view',
            'notifications.view',
            'notifications.create',
            'notifications.edit',
            'users.edit_access',
            'roles.view',
            'permissions.view',
        ]);

        Role::findByName('super_admin', $guardName)->givePermissionTo(Permission::query()->where('guard_name', $guardName)->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

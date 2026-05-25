<?php

use App\Http\Controllers\Api\AdminInvitationController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Catalogs\HospitalController;
use App\Http\Controllers\Api\Catalogs\OfficeController;
use App\Http\Controllers\Api\Catalogs\SpecializationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\DoctorScheduleController;
use App\Http\Controllers\Api\ScheduleCalendarController;
use App\Http\Controllers\Api\AI\AiConversationController;
use App\Http\Controllers\Api\AI\AiMessageController;
use App\Http\Controllers\Api\AI\AiTriageEventController;
use App\Http\Controllers\Api\Chat\ChatMessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\SmsBlastController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\Rbac\PermissionController as RbacPermissionController;
use App\Http\Controllers\Api\Rbac\RoleController as RbacRoleController;
use App\Http\Controllers\Api\Rbac\UserAccessController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('admin')->group(function () {
    Route::prefix('invitations')->group(function () {
        Route::get('/{token}', [AdminInvitationController::class, 'show']);
        Route::post('/accept', [AdminInvitationController::class, 'accept']);

        Route::middleware(['auth:sanctum', 'permission:invite_admins'])->group(function () {
            Route::post('/', [AdminInvitationController::class, 'store']);
        });
    });
});

Route::middleware('auth:sanctum')->prefix('chat')->group(function () {
    Route::post('/message', [ChatMessageController::class, 'store']);
    Route::post('/find-doctor', [ChatMessageController::class, 'findDoctor']);
});

Route::apiResource('hospitals', HospitalController::class);
Route::apiResource('offices', OfficeController::class);
Route::apiResource('specializations', SpecializationController::class);

// Must be declared before apiResource to prevent 'available' being
// matched as the {doctor} wildcard.
Route::get('doctors/available', [DoctorController::class, 'available']);
Route::apiResource('doctors', DoctorController::class);
Route::apiResource('doctors.schedules', DoctorScheduleController::class)->parameters(['schedules' => 'schedule']);

Route::get('schedules', [ScheduleCalendarController::class, 'index']);

// search must be declared before apiResource to prevent 'search' being
// matched as the {patient} wildcard.
Route::get('patients/search', [PatientController::class, 'search']);
Route::apiResource('patients', PatientController::class);

Route::put('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus']);
Route::apiResource('appointments', AppointmentController::class);

Route::apiResource('prescriptions', PrescriptionController::class);

Route::apiResource('users', UserController::class);

Route::apiResource('notifications', NotificationController::class);
Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);

Route::apiResource('sms-blasts', SmsBlastController::class)->parameters([
    'sms-blasts' => 'smsBlast',
]);

Route::apiResource('ai-conversations', AiConversationController::class)->parameters([
    'ai-conversations' => 'aiConversation',
]);
Route::apiResource('ai-messages', AiMessageController::class)->parameters([
    'ai-messages' => 'aiMessage',
]);
Route::apiResource('ai-triage-events', AiTriageEventController::class)->parameters([
    'ai-triage-events' => 'aiTriageEvent',
]);

Route::prefix('dashboard')->middleware(['auth:sanctum', 'role:super_admin|admin|doctor'])->group(function () {
    Route::get('/stats', [DashboardController::class, 'stats']);
    Route::get('/appointments/monthly', [DashboardController::class, 'monthlyAppointments']);
    Route::get('/notifications', [DashboardController::class, 'notifications']);
    Route::put('/notifications/mark-all-read', [DashboardController::class, 'markAllNotificationsRead']);
});

Route::prefix('rbac')->group(function () {
    Route::apiResource('roles', RbacRoleController::class);
    Route::apiResource('permissions', RbacPermissionController::class);

    Route::get('users/{user}/access', [UserAccessController::class, 'show']);
    Route::put('users/{user}/roles', [UserAccessController::class, 'syncRoles']);
    Route::put('users/{user}/permissions', [UserAccessController::class, 'syncPermissions']);
});

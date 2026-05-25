<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notifications\NotificationIndexRequest;
use App\Http\Requests\Notifications\NotificationUpsertRequest;
use App\Models\Notification;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {
        $this->middleware(['auth:sanctum', 'permission:notifications.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:notifications.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:notifications.edit'])->only(['update', 'markRead']);
        $this->middleware(['auth:sanctum', 'permission:notifications.delete'])->only(['destroy']);
    }

    public function index(NotificationIndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 15);

        $query = Notification::query()->orderByDesc('created_at');

        if (array_key_exists('recipient_user_id', $validated) && $validated['recipient_user_id'] !== null) {
            $query->where('recipient_user_id', (int) $validated['recipient_user_id']);
        }

        if (array_key_exists('recipient_role', $validated) && $validated['recipient_role'] !== null) {
            $query->where('recipient_role', (string) $validated['recipient_role']);
        }

        if (array_key_exists('unread', $validated) && $validated['unread']) {
            $query->whereNull('read_at');
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(NotificationUpsertRequest $request): JsonResponse
    {
        $data = $request->validated();

        $appointment = null;
        if (! empty($data['appointment_id'])) {
            $appointment = \App\Models\Appointment::query()->find((int) $data['appointment_id']);
        }

        if (! empty($data['recipient_user_id'])) {
            $recipient = User::query()->findOrFail((int) $data['recipient_user_id']);
            $notification = $this->notificationService->sendToUser(
                recipient: $recipient,
                title: (string) $data['title'],
                body: (string) $data['body'],
                type: $data['type'] ?? null,
                appointment: $appointment,
            );
        } else {
            $notification = $this->notificationService->broadcastToRole(
                role: (string) $data['recipient_role'],
                title: (string) $data['title'],
                body: (string) $data['body'],
                type: $data['type'] ?? null,
                appointment: $appointment,
            );
        }

        return response()->json(['data' => $notification], 201);
    }

    public function show(Notification $notification): JsonResponse
    {
        return response()->json(['data' => $notification]);
    }

    public function update(NotificationUpsertRequest $request, Notification $notification): JsonResponse
    {
        $notification->update($request->validated());

        return response()->json(['data' => $notification->fresh()]);
    }

    public function markRead(Notification $notification): JsonResponse
    {
        $notification = $this->notificationService->markRead($notification);

        return response()->json(['data' => $notification]);
    }

    public function destroy(Notification $notification): JsonResponse
    {
        $notification->delete();

        return response()->json([], 204);
    }
}

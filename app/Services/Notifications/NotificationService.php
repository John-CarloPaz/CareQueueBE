<?php

namespace App\Services\Notifications;

use App\Models\Appointment;
use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public function __construct(
        private readonly NotificationPublisher $publisher,
    ) {
    }

    public function sendToUser(
        User $recipient,
        string $title,
        string $body,
        ?string $type = null,
        ?Appointment $appointment = null,
    ): Notification {
        $notification = Notification::query()->create([
            'recipient_user_id' => $recipient->id,
            'recipient_role' => null,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'appointment_id' => $appointment?->id,
            'created_at' => now(),
        ]);

        $this->publisher->publish($notification);

        return $notification;
    }

    public function broadcastToRole(
        string $role,
        string $title,
        string $body,
        ?string $type = null,
        ?Appointment $appointment = null,
    ): Notification {
        $notification = Notification::query()->create([
            'recipient_user_id' => null,
            'recipient_role' => $role,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'appointment_id' => $appointment?->id,
            'created_at' => now(),
        ]);

        $this->publisher->publish($notification);

        return $notification;
    }

    public function markRead(Notification $notification): Notification
    {
        if (! $notification->read_at) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return $notification;
    }
}

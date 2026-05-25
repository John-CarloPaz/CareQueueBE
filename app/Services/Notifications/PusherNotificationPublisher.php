<?php

namespace App\Services\Notifications;

use App\Models\Notification;
use Pusher\Pusher;

class PusherNotificationPublisher implements NotificationPublisher
{
    public function publish(Notification $notification): void
    {
        $config = config('services.pusher');

        if (empty($config['key']) || empty($config['secret']) || empty($config['app_id']) || empty($config['cluster'])) {
            return;
        }

        $pusher = new Pusher(
            $config['key'],
            $config['secret'],
            $config['app_id'],
            [
                'cluster' => $config['cluster'],
                'useTLS' => (bool) ($config['use_tls'] ?? true),
            ]
        );

        $channel = $notification->recipient_user_id
            ? 'user-' . $notification->recipient_user_id
            : ($notification->recipient_role ? 'role-' . $notification->recipient_role : 'broadcast');

        $pusher->trigger($channel, 'notification.created', [
            'id' => $notification->id,
            'title' => $notification->title,
            'body' => $notification->body,
            'type' => $notification->type,
            'appointment_id' => $notification->appointment_id,
            'created_at' => optional($notification->created_at)->toISOString(),
        ]);
    }
}

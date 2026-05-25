<?php

namespace App\Services\Notifications;

use App\Models\Notification;

interface NotificationPublisher
{
    public function publish(Notification $notification): void;
}

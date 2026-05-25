<?php

namespace App\Providers;

use App\Services\AdminInvitations\AdminInvitationService;
use App\Services\AdminInvitations\EloquentAdminInvitationService;
use App\Services\Notifications\NotificationPublisher;
use App\Services\Notifications\PusherNotificationPublisher;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Transport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdminInvitationService::class, EloquentAdminInvitationService::class);
        $this->app->bind(NotificationPublisher::class, PusherNotificationPublisher::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('brevo', function (array $config) {
            $key = $config['key'] ?? null;

            if (! is_string($key) || trim($key) === '') {
                throw new \InvalidArgumentException('BREVO_API_KEY is not configured.');
            }

            $dsn = 'brevo+api://'.rawurlencode($key).'@default';

            return Transport::fromDsn($dsn);
        });
    }
}

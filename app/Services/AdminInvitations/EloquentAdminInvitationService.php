<?php

namespace App\Services\AdminInvitations;

use App\Mail\AdminInvitationMail;
use App\Models\AdminInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EloquentAdminInvitationService implements AdminInvitationService
{
    public function invite(string $email, User $invitedBy): string
    {
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);

        $expiresAt = now()->addHours((int) config('carequeue.admin_invite.expires_hours', 48));

        AdminInvitation::query()->updateOrCreate(
            ['email' => $email],
            [
                'token_hash' => $tokenHash,
                'invited_by_user_id' => $invitedBy->id,
                'expires_at' => $expiresAt,
                'accepted_at' => null,
                'created_at' => now(),
            ]
        );

        $inviteUrl = rtrim((string) config('carequeue.frontend_url'), '/')
            . '/admin/invitations/accept?token=' . $token;

        Mail::to($email)->send(new AdminInvitationMail($inviteUrl, $expiresAt));

        return $token;
    }

    public function getValidInvitation(string $token): ?AdminInvitation
    {
        $tokenHash = hash('sha256', $token);

        return AdminInvitation::query()
            ->where('token_hash', $tokenHash)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function accept(string $token, string $username, string $password, ?string $name = null): User
    {
        return DB::transaction(function () use ($token, $username, $password, $name) {
            $invitation = $this->getValidInvitation($token);

            if (! $invitation) {
                abort(404, 'Invitation is invalid or expired.');
            }

            $user = User::query()->firstOrNew(['email' => $invitation->email]);

            $user->forceFill([
                'role' => 'admin',
                'username' => $username,
                'name' => $name ?: $user->name,
                'password_hash' => Hash::make($password),
                'is_active' => true,
            ])->save();

            if (! $user->hasRole('admin')) {
                $user->assignRole('admin');
            }

            $invitation->forceFill([
                'accepted_at' => now(),
            ])->save();

            return $user;
        });
    }
}

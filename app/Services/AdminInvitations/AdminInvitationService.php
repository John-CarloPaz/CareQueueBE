<?php

namespace App\Services\AdminInvitations;

use App\Models\AdminInvitation;
use App\Models\User;

interface AdminInvitationService
{
    /**
     * Creates (or replaces) an invitation and sends it via email.
     */
    public function invite(string $email, User $invitedBy): string;

    /**
     * Returns the invitation if the token is valid, unexpired and unused.
     */
    public function getValidInvitation(string $token): ?AdminInvitation;

    /**
     * Accept an invitation, creating or promoting a user to admin.
     */
    public function accept(string $token, string $username, string $password, ?string $name = null): User;
}

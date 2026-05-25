<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminInvitations\AcceptAdminInvitationRequest;
use App\Http\Requests\AdminInvitations\InviteAdminRequest;
use App\Services\AdminInvitations\AdminInvitationService;
use Illuminate\Http\JsonResponse;

class AdminInvitationController extends Controller
{
    public function __construct(
        private readonly AdminInvitationService $adminInvitationService,
    ) {
    }

    public function store(InviteAdminRequest $request): JsonResponse
    {
        $email = (string) $request->validated('email');
        $invitedBy = $request->user();

        $this->adminInvitationService->invite($email, $invitedBy);

        return response()->json(['message' => 'Invitation sent.']);
    }

    public function show(string $token): JsonResponse
    {
        $invitation = $this->adminInvitationService->getValidInvitation($token);

        if (! $invitation) {
            return response()->json(['valid' => false], 404);
        }

        return response()->json([
            'valid' => true,
            'email' => $invitation->email,
            'expires_at' => $invitation->expires_at,
        ]);
    }

    public function accept(AcceptAdminInvitationRequest $request): JsonResponse
    {
        $user = $this->adminInvitationService->accept(
            token: (string) $request->validated('token'),
            username: (string) $request->validated('username'),
            password: (string) $request->validated('password'),
            name: $request->validated('name'),
        );

        return response()->json([
            'message' => 'Invitation accepted.',
            'user' => $user,
        ]);
    }
}

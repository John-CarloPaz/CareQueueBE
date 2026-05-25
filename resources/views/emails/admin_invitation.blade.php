<p>You have been invited to become an admin in CareQueue.</p>

<p>
    Click this link to accept the invitation and set your username and password:
    <a href="{{ $inviteUrl }}">Accept invitation</a>
</p>

<p>This invitation expires at: {{ $expiresAt->toDayDateTimeString() }}</p>

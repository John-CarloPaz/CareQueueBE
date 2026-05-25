<?php

namespace App\Http\Controllers\Api\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatFindDoctorRequest;
use App\Http\Requests\Chat\ChatMessageRequest;
use App\Services\Chat\ChatOrchestrator;
use Illuminate\Http\JsonResponse;

class ChatMessageController extends Controller
{
    public function store(ChatMessageRequest $request, ChatOrchestrator $chat): JsonResponse
    {
        $result = $chat->handle(
            user: $request->user(),
            sessionId: $request->validated('session_id'),
            message: $request->validated('message'),
            forceFindDoctor: (bool) ($request->validated('find_doctor') ?? false),
        );

        return response()->json($result);
    }

    public function findDoctor(ChatFindDoctorRequest $request, ChatOrchestrator $chat): JsonResponse
    {
        $result = $chat->findDoctor(
            user: $request->user(),
            sessionId: $request->validated('session_id'),
        );

        return response()->json($result);
    }
}

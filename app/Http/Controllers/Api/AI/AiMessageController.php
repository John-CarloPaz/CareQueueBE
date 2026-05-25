<?php

namespace App\Http\Controllers\Api\AI;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\AiMessageUpsertRequest;
use App\Models\AiMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiMessageController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:ai_messages.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:ai_messages.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:ai_messages.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:ai_messages.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $query = AiMessage::query()->with('conversation')->orderByDesc('created_at');
        if ($request->filled('conversation_id')) {
            $query->where('conversation_id', (int) $request->query('conversation_id'));
        }
        if ($request->filled('sender')) {
            $query->where('sender', (string) $request->query('sender'));
        }
        return response()->json($query->paginate($perPage));
    }

    public function store(AiMessageUpsertRequest $request): JsonResponse
    {
        $message = AiMessage::query()->create($request->validated());
        return response()->json(['data' => $message->load('conversation')], 201);
    }

    public function show(AiMessage $aiMessage): JsonResponse
    {
        return response()->json(['data' => $aiMessage->load('conversation')]);
    }

    public function update(AiMessageUpsertRequest $request, AiMessage $aiMessage): JsonResponse
    {
        $aiMessage->update($request->validated());
        return response()->json(['data' => $aiMessage->fresh()->load('conversation')]);
    }

    public function destroy(AiMessage $aiMessage): JsonResponse
    {
        $aiMessage->delete();
        return response()->json([], 204);
    }
}

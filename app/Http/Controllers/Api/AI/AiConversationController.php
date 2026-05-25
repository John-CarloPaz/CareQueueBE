<?php

namespace App\Http\Controllers\Api\AI;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\AiConversationUpsertRequest;
use App\Models\AiConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiConversationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:ai_conversations.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:ai_conversations.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:ai_conversations.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:ai_conversations.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $query = AiConversation::query()->with('patient')->orderByDesc('created_at');
        if ($request->filled('patient_id')) {
            $query->where('patient_id', (int) $request->query('patient_id'));
        }
        return response()->json($query->paginate($perPage));
    }

    public function store(AiConversationUpsertRequest $request): JsonResponse
    {
        $conversation = AiConversation::query()->create($request->validated());
        return response()->json(['data' => $conversation->load('patient')], 201);
    }

    public function show(AiConversation $aiConversation): JsonResponse
    {
        return response()->json(['data' => $aiConversation->load(['patient', 'messages'])]);
    }

    public function update(AiConversationUpsertRequest $request, AiConversation $aiConversation): JsonResponse
    {
        $aiConversation->update($request->validated());
        return response()->json(['data' => $aiConversation->fresh()->load(['patient', 'messages'])]);
    }

    public function destroy(AiConversation $aiConversation): JsonResponse
    {
        $aiConversation->delete();
        return response()->json([], 204);
    }
}

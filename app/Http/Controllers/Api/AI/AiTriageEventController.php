<?php

namespace App\Http\Controllers\Api\AI;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\AiTriageEventUpsertRequest;
use App\Models\AiTriageEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiTriageEventController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:ai_triage_events.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:ai_triage_events.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:ai_triage_events.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:ai_triage_events.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);
        $query = AiTriageEvent::query()->with(['patient', 'predictedSpecialization'])->orderByDesc('created_at');
        if ($request->filled('patient_id')) {
            $query->where('patient_id', (int) $request->query('patient_id'));
        }
        return response()->json($query->paginate($perPage));
    }

    public function store(AiTriageEventUpsertRequest $request): JsonResponse
    {
        $event = AiTriageEvent::query()->create($request->validated());
        return response()->json(['data' => $event->load(['patient', 'predictedSpecialization'])], 201);
    }

    public function show(AiTriageEvent $aiTriageEvent): JsonResponse
    {
        return response()->json(['data' => $aiTriageEvent->load(['patient', 'predictedSpecialization'])]);
    }

    public function update(AiTriageEventUpsertRequest $request, AiTriageEvent $aiTriageEvent): JsonResponse
    {
        $aiTriageEvent->update($request->validated());
        return response()->json(['data' => $aiTriageEvent->fresh()->load(['patient', 'predictedSpecialization'])]);
    }

    public function destroy(AiTriageEvent $aiTriageEvent): JsonResponse
    {
        $aiTriageEvent->delete();
        return response()->json([], 204);
    }
}

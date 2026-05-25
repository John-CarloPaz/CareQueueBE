<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SmsBlasts\SmsBlastUpsertRequest;
use App\Models\SmsBlastHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsBlastController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:sms_blasts.view'])->only(['index', 'show']);
        $this->middleware(['auth:sanctum', 'permission:sms_blasts.create'])->only(['store']);
        $this->middleware(['auth:sanctum', 'permission:sms_blasts.edit'])->only(['update']);
        $this->middleware(['auth:sanctum', 'permission:sms_blasts.delete'])->only(['destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        $query = SmsBlastHistory::query()->orderByDesc('sent_at')->orderByDesc('scheduled_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sent_at', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sent_at', '<=', (string) $request->query('date_to'));
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(SmsBlastUpsertRequest $request): JsonResponse
    {
        $blast = SmsBlastHistory::query()->create($request->validated());

        return response()->json(['data' => $blast], 201);
    }

    public function show(SmsBlastHistory $smsBlast): JsonResponse
    {
        return response()->json(['data' => $smsBlast]);
    }

    public function update(SmsBlastUpsertRequest $request, SmsBlastHistory $smsBlast): JsonResponse
    {
        $smsBlast->update($request->validated());

        return response()->json(['data' => $smsBlast->fresh()]);
    }

    public function destroy(SmsBlastHistory $smsBlast): JsonResponse
    {
        $smsBlast->delete();

        return response()->json([], 204);
    }
}

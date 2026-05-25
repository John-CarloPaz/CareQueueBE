<?php

namespace App\Services\Chat;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiTriageEvent;
use App\Models\Appointment;
use App\Models\Specialization;
use App\Models\User;
use App\Services\Chat\Llm\BaymaxLlmService;
use App\Services\Chat\Triage\DeterministicTriageEngine;
use App\Services\Chat\Triage\DoctorMatcher;
use App\Services\Chat\Triage\SpecializationResolver;
use App\Services\Chat\Triage\SymptomAccumulator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ChatOrchestrator
{
    public function __construct(
        private readonly BaymaxLlmService $llm,
        private readonly SymptomAccumulator $symptomAccumulator,
        private readonly DeterministicTriageEngine $triage,
        private readonly DoctorMatcher $doctorMatcher,
        private readonly SpecializationResolver $specializationResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, ?string $sessionId, string $message, bool $forceFindDoctor): array
    {
        $patient = $user->patient;
        abort_if(! $patient, 403, 'Only patients can use chat triage.');

        $patientAge = $this->resolvePatientAge($patient?->age, $patient?->date_of_birth);
        $patientContext = $this->buildPatientContext($patient->id, $patient->first_name, $patient->last_name, $patientAge, $patient->gender);

        $sessionId = $sessionId ?: Str::uuid()->toString();

        $conversation = AiConversation::query()->firstOrCreate(
            ['patient_id' => $patient->id, 'session_id' => $sessionId],
            [
                'created_at' => CarbonImmutable::now(),
                'collected_symptoms' => [],
                'confidence_score' => 0,
                'is_ready_for_triage' => false,
            ]
        );

        AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender' => 'user',
            'content' => $message,
            'created_at' => CarbonImmutable::now(),
        ]);

        $history = AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit((int) config('carequeue.chat.history_limit', 20))
            ->get()
            ->reverse()
            ->values();

        $llmResult = $this->llm->respond(
            userMessage: $message,
            history: $history->map(fn (AiMessage $m) => ['sender' => $m->sender, 'content' => $m->content])->all(),
            patientContext: $patientContext,
        );

        $extractedSymptoms = Arr::wrap($llmResult['extracted_symptoms'] ?? []);
        $extractionConfidence = (float) ($llmResult['extraction_confidence'] ?? 0);
        $llmReady = (bool) ($llmResult['llm_ready_for_triage'] ?? false);

        $accumulation = $this->symptomAccumulator->accumulate(
            existing: Arr::wrap($conversation->collected_symptoms ?? []),
            incoming: $extractedSymptoms,
        );

        $conversation->fill([
            'collected_symptoms' => $accumulation['symptoms'],
            'confidence_score' => max((float) ($conversation->confidence_score ?? 0), $extractionConfidence),
        ]);

        $autoReady = $this->shouldAutoTriage(
            symptomCount: count($accumulation['symptoms']),
            confidence: (float) $conversation->confidence_score,
            llmReady: $llmReady,
        );

        $isReadyForTriage = $forceFindDoctor || $autoReady;
        $conversation->is_ready_for_triage = $isReadyForTriage;
        $conversation->save();

        $triagePayload = null;

        if ($isReadyForTriage) {
            $match = $this->triage->matchSymptoms($accumulation['symptoms'], $patientAge);

            $specializationIds = array_values(array_filter(array_map(
                fn ($row) => $row['specialization_id'] ?? null,
                $match['matched_specialties']
            )));

            // If mapping produced no specialization IDs, force Internal Medicine.
            if (empty($specializationIds)) {
                $fallbackName = $this->fallbackSpecializationName($patientAge);
                $internalMedId = $this->specializationResolver->resolveIdByName($fallbackName);

                if ($internalMedId) {
                    $specializationIds = [$internalMedId];
                    $match['fallback_used'] = true;
                }
            }

            $doctors = $this->doctorMatcher->recommend(
                specializationIds: $specializationIds,
                symptomMatchScores: $match['specialty_score_by_id'],
            );

            $conversation->last_triaged_at = CarbonImmutable::now();
            $conversation->save();

            $event = AiTriageEvent::query()->create([
                'patient_id' => $patient->id,
                'conversation_id' => $conversation->id,
                'symptoms' => $accumulation['symptoms'],
                'predicted_specialization_id' => $match['predicted_specialization_id'],
                'confidence' => $match['predicted_confidence'],
                'recommended_doctor_ids' => array_map(fn ($d) => $d['doctor_id'], $doctors),
                'trigger_reason' => $forceFindDoctor ? 'manual' : 'auto',
                'matched_specializations' => $match['matched_specialties'],
                'fallback_used' => (bool) ($match['fallback_used'] ?? false),
                'created_at' => CarbonImmutable::now(),
            ]);

            $triagePayload = [
                'triage_event_id' => $event->id,
                'matched_specialties' => $match['matched_specialties'],
                'fallback_used' => (bool) ($match['fallback_used'] ?? false),
                'recommended_doctors' => $doctors,
            ];
        }

        $assistantReply = (string) ($llmResult['reply'] ?? config('carequeue.chat.fallback_reply'));

        AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender' => 'assistant',
            'content' => $assistantReply,
            'raw_payload' => $llmResult['raw_payload'] ?? null,
            'created_at' => CarbonImmutable::now(),
        ]);

        return [
            'session_id' => $conversation->session_id,
            'conversation_id' => $conversation->id,
            'reply' => $assistantReply,
            'extracted_symptoms' => $extractedSymptoms,
            'collected_symptoms' => $accumulation['symptoms'],
            'confidence_score' => (float) $conversation->confidence_score,
            'is_ready_for_triage' => $isReadyForTriage,
            'triage' => $triagePayload,
        ];
    }

    /**
     * Trigger triage + doctor routing without recording a new user message.
     *
     * @return array<string, mixed>
     */
    public function findDoctor(User $user, string $sessionId): array
    {
        $patient = $user->patient;
        abort_if(! $patient, 403, 'Only patients can use chat triage.');

        $patientAge = $this->resolvePatientAge($patient?->age, $patient?->date_of_birth);

        $conversation = AiConversation::query()->firstOrCreate(
            ['patient_id' => $patient->id, 'session_id' => $sessionId],
            [
                'created_at' => CarbonImmutable::now(),
                'collected_symptoms' => [],
                'confidence_score' => 0,
                'is_ready_for_triage' => true,
            ]
        );

        $symptoms = Arr::wrap($conversation->collected_symptoms ?? []);

        $match = $this->triage->matchSymptoms($symptoms, $patientAge);

        $specializationIds = array_values(array_filter(array_map(
            fn ($row) => $row['specialization_id'] ?? null,
            $match['matched_specialties']
        )));

        if (empty($specializationIds)) {
            $fallbackName = $this->fallbackSpecializationName($patientAge);
            $internalMedId = $this->specializationResolver->resolveIdByName($fallbackName);

            if ($internalMedId) {
                $specializationIds = [$internalMedId];
                $match['fallback_used'] = true;
            }
        }

        $doctors = $this->doctorMatcher->recommend(
            specializationIds: $specializationIds,
            symptomMatchScores: $match['specialty_score_by_id'],
        );

        $conversation->is_ready_for_triage = true;
        $conversation->last_triaged_at = CarbonImmutable::now();
        $conversation->save();

        $event = AiTriageEvent::query()->create([
            'patient_id' => $patient->id,
            'conversation_id' => $conversation->id,
            'symptoms' => $symptoms,
            'predicted_specialization_id' => $match['predicted_specialization_id'],
            'confidence' => $match['predicted_confidence'],
            'recommended_doctor_ids' => array_map(fn ($d) => $d['doctor_id'], $doctors),
            'trigger_reason' => 'manual',
            'matched_specializations' => $match['matched_specialties'],
            'fallback_used' => (bool) ($match['fallback_used'] ?? false),
            'created_at' => CarbonImmutable::now(),
        ]);

        $reply = count($doctors) > 0
            ? 'I found available doctors that match your symptoms. You can review the recommendations now.'
            : 'I could not find an available doctor right now. Please try again later.';

        AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender' => 'assistant',
            'content' => $reply,
            'created_at' => CarbonImmutable::now(),
        ]);

        return [
            'session_id' => $conversation->session_id,
            'conversation_id' => $conversation->id,
            'reply' => $reply,
            'collected_symptoms' => $symptoms,
            'confidence_score' => (float) ($conversation->confidence_score ?? 0),
            'is_ready_for_triage' => true,
            'triage' => [
                'triage_event_id' => $event->id,
                'matched_specialties' => $match['matched_specialties'],
                'fallback_used' => (bool) ($match['fallback_used'] ?? false),
                'recommended_doctors' => $doctors,
            ],
        ];
    }

    private function shouldAutoTriage(int $symptomCount, float $confidence, bool $llmReady): bool
    {
        $threshold = (float) config('carequeue.triage.auto_confidence_threshold', 0.70);
        $minSymptoms = (int) config('carequeue.triage.auto_min_symptoms', 3);

        if ($symptomCount >= $minSymptoms && $confidence >= $threshold) {
            return true;
        }

        // If LLM indicates readiness, still require at least 1 symptom.
        return $llmReady && $symptomCount >= 1;
    }

    private function resolvePatientAge(?int $age, $dateOfBirth): ?int
    {
        if (! is_null($age)) {
            return $age;
        }

        if ($dateOfBirth) {
            try {
                return CarbonImmutable::parse($dateOfBirth)->age;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPatientContext(int $patientId, ?string $firstName, ?string $lastName, ?int $age, ?string $gender): array
    {
        $recent = Appointment::query()
            ->where('patient_id', $patientId)
            ->with(['doctor.specialization:id,name'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')
            ->limit(3)
            ->get();

        return [
            'patient' => [
                'name' => trim((string) ($firstName . ' ' . $lastName)),
                'age' => $age,
                'gender' => $gender,
            ],
            'previous_consultations' => $recent->map(fn (Appointment $a) => [
                'date' => $a->appointment_date?->toDateString(),
                'doctor_specialization' => $a->doctor?->specialization?->name,
                'status' => $a->status,
            ])->values()->all(),
        ];
    }

    private function fallbackSpecializationName(?int $patientAge): string
    {
        $childMax = (int) config('carequeue.triage.child_age_max', 17);

        if (! is_null($patientAge) && $patientAge <= $childMax) {
            return (string) config('carequeue.triage.fallback_specialization_name_child', 'Pediatrics');
        }

        return (string) config('carequeue.triage.fallback_specialization_name', 'Internal Medicine');
    }
}

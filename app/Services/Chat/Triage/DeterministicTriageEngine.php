<?php

namespace App\Services\Chat\Triage;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DeterministicTriageEngine
{
    public function __construct(
        private readonly SpecializationResolver $specializationResolver,
        private readonly LlmSpecialtyClassifier $llmSpecialtyClassifier,
    ) {}

    /**
     * @param array<int, string> $symptoms
        * @param int|null $patientAge
     * @return array{
     *   matched_specialties: array<int, array{specialization_id:int, name:string, score:float}>,
     *   predicted_specialization_id: int|null,
     *   predicted_confidence: float|null,
     *   specialty_score_by_id: array<int, float>,
     *   fallback_used?: bool
     * }
     */
        public function matchSymptoms(array $symptoms, ?int $patientAge = null): array
    {
        $symptomsText = Str::lower(implode(' | ', $symptoms));

        /** @var array<string, array<int, string>> $map */
        $map = (array) config('carequeue.triage.specialty_keywords', []);

        $scoresByName = [];
        foreach ($map as $specialtyName => $keywords) {
            $keywords = array_values(array_filter(array_map('strval', Arr::wrap($keywords))));
            if (empty($keywords)) {
                continue;
            }

            $hits = 0;
            foreach ($keywords as $kw) {
                $kw = Str::lower($kw);
                if ($kw !== '' && str_contains($symptomsText, $kw)) {
                    $hits++;
                }
            }

            if ($hits === 0) {
                continue;
            }

            $scoresByName[$specialtyName] = $hits / count($keywords);
        }

        arsort($scoresByName);

        $topNames = array_slice(array_keys($scoresByName), 0, (int) config('carequeue.triage.max_specialties', 3));
        $resolved = $this->specializationResolver->resolveMany($topNames);

        $matched = [];
        $scoreById = [];

        foreach ($topNames as $name) {
            $spec = $resolved[$name] ?? null;
            if (! $spec) {
                continue;
            }

            $score = (float) ($scoresByName[$name] ?? 0);
            $matched[] = [
                'specialization_id' => $spec->id,
                'name' => $spec->name,
                'score' => $score,
            ];
            $scoreById[$spec->id] = $score;
        }

        $predictedId = $matched[0]['specialization_id'] ?? null;
        $predictedConfidence = $matched[0]['score'] ?? null;

        // Optional: if deterministic mapping produced no matches, ask LLM to pick from DB list.
        if (empty($matched) && (bool) config('carequeue.triage.enable_llm_specialty_fallback', false)) {
            $llm = $this->llmSpecialtyClassifier->classify($symptoms);
            $min = (float) config('carequeue.triage.llm_specialty_min_confidence', 0.60);

            $llmMatched = [];
            $llmScoreById = [];

            foreach (Arr::wrap($llm['matched_specialties'] ?? []) as $row) {
                $name = (string) ($row['name'] ?? '');
                $score = (float) ($row['score'] ?? 0);
                if ($name === '' || $score < $min) {
                    continue;
                }

                $spec = $this->specializationResolver->resolveByName($name);
                if (! $spec) {
                    continue;
                }

                $llmMatched[] = [
                    'specialization_id' => $spec->id,
                    'name' => $spec->name,
                    'score' => $score,
                ];
                $llmScoreById[$spec->id] = $score;
            }

            if (! empty($llmMatched)) {
                usort($llmMatched, fn ($a, $b) => $b['score'] <=> $a['score']);
                $matched = array_slice($llmMatched, 0, (int) config('carequeue.triage.max_specialties', 3));
                $scoreById = $llmScoreById;
                $predictedId = $matched[0]['specialization_id'] ?? null;
                $predictedConfidence = $matched[0]['score'] ?? null;
            }
        }

        $fallbackUsed = false;
        if (! $predictedId) {
            $childMax = (int) config('carequeue.triage.child_age_max', 17);
            $fallbackName = (! is_null($patientAge) && $patientAge <= $childMax)
                ? (string) config('carequeue.triage.fallback_specialization_name_child', 'Pediatrics')
                : (string) config('carequeue.triage.fallback_specialization_name', 'Internal Medicine');

            $fallbackId = $this->specializationResolver->resolveIdByName($fallbackName);
            if ($fallbackId) {
                $matched = [[
                    'specialization_id' => $fallbackId,
                    'name' => $fallbackName,
                    'score' => 0.1,
                ]];
                $predictedId = $fallbackId;
                $predictedConfidence = 0.1;
                $scoreById[$fallbackId] = 0.1;
                $fallbackUsed = true;
            }
        }

        $result = [
            'matched_specialties' => $matched,
            'predicted_specialization_id' => $predictedId,
            'predicted_confidence' => is_null($predictedConfidence) ? null : (float) $predictedConfidence,
            'specialty_score_by_id' => $scoreById,
            'fallback_used' => $fallbackUsed,
        ];

        Log::info('SpecialtyMatch', [
            'symptoms' => $symptoms,
            'result' => $result,
        ]);

        return $result;
    }
}

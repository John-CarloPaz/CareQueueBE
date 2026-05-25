<?php

namespace App\Services\Chat\Triage;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class LlmSpecialtyClassifier
{
    public function __construct(
        private readonly SpecializationVocabulary $vocabulary,
    ) {}

    /**
     * @param array<int, string> $symptoms
     * @return array{matched_specialties: array<int, array{name:string, score:float}>, predicted_name: string|null, predicted_confidence: float|null, raw_payload?: mixed}
     */
    public function classify(array $symptoms): array
    {
        $apiKey = config('services.openai.api_key');
        if (! $apiKey) {
            return ['matched_specialties' => [], 'predicted_name' => null, 'predicted_confidence' => null, 'raw_payload' => ['error' => 'OPENAI_API_KEY missing']];
        }

        $model = (string) config('services.openai.model', 'gpt-4o-mini');
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        $allowed = $this->vocabulary->names();
        if (empty($allowed)) {
            return ['matched_specialties' => [], 'predicted_name' => null, 'predicted_confidence' => null, 'raw_payload' => ['error' => 'No specializations in DB']];
        }

        $schema = [
            'name' => 'specialty_classification',
            'schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'matched_specialties' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'properties' => [
                                'name' => ['type' => 'string'],
                                'score' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                            ],
                            'required' => ['name', 'score'],
                        ],
                    ],
                ],
                'required' => ['matched_specialties'],
            ],
            'strict' => true,
        ];

        $messages = [
            [
                'role' => 'system',
                'content' => implode("\n", [
                    'You are a medical routing classifier. You do NOT diagnose; you only pick relevant doctor specialties from an allowed list.',
                    'Choose up to 3 specialties from the allowed list ONLY. Use the name EXACTLY as given.',
                    'Return JSON only matching the schema.',
                    'Allowed specialties:',
                    implode(' | ', $allowed),
                ]),
            ],
            [
                'role' => 'user',
                'content' => 'Symptoms: ' . implode(', ', $symptoms),
            ],
        ];

        $payload = [
            'model' => $model,
            'temperature' => 0.0,
            'messages' => $messages,
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => $schema,
            ],
        ];

        $http = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout((int) config('carequeue.chat.timeout_seconds', 20));

        $resp = $http->post("{$baseUrl}/chat/completions", $payload);

        if ($resp->status() === 400) {
            $bodyText = (string) $resp->body();
            if (str_contains($bodyText, 'response_format') || str_contains($bodyText, 'json_schema')) {
                $payloadFallback = $payload;
                unset($payloadFallback['response_format']);
                $payloadFallback['messages'][] = [
                    'role' => 'system',
                    'content' => 'Return ONLY JSON: {"matched_specialties":[{"name":"<allowed>","score":0.0-1.0}]}',
                ];
                $resp = $http->post("{$baseUrl}/chat/completions", $payloadFallback);
            }
        }

        if (! $resp->ok()) {
            return ['matched_specialties' => [], 'predicted_name' => null, 'predicted_confidence' => null, 'raw_payload' => ['http_status' => $resp->status(), 'body' => $resp->json()]];
        }

        $json = $resp->json();
        $content = data_get($json, 'choices.0.message.content');
        $decoded = is_string($content) ? json_decode($content, true) : null;
        if (! is_array($decoded)) {
            return ['matched_specialties' => [], 'predicted_name' => null, 'predicted_confidence' => null, 'raw_payload' => ['openai' => $json, 'parse_error' => true]];
        }

        $matched = [];
        foreach (Arr::wrap($decoded['matched_specialties'] ?? []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $score = (float) ($row['score'] ?? 0);
            if ($name === '') {
                continue;
            }
            // Hard filter: keep only DB-allowed names.
            if (! in_array($name, $allowed, true)) {
                continue;
            }
            $matched[] = ['name' => $name, 'score' => max(0.0, min(1.0, $score))];
        }

        usort($matched, fn ($a, $b) => $b['score'] <=> $a['score']);
        $matched = array_slice($matched, 0, 3);

        return [
            'matched_specialties' => $matched,
            'predicted_name' => $matched[0]['name'] ?? null,
            'predicted_confidence' => isset($matched[0]) ? (float) $matched[0]['score'] : null,
            'raw_payload' => ['openai' => $json],
        ];
    }
}

<?php

namespace App\Services\Chat\Llm;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;

class BaymaxLlmService
{
    /**
     * @param array<int, array{sender:string, content:string}> $history
     * @param array<string, mixed>|null $patientContext
     * @return array{reply:string, extracted_symptoms:array<int,string>, extraction_confidence:float, llm_ready_for_triage:bool, raw_payload?:mixed}
     */
    public function respond(string $userMessage, array $history, ?array $patientContext = null): array
    {
        $apiKey = config('services.openai.api_key');

        if (! $apiKey) {
            return [
                'reply' => (string) config('carequeue.chat.fallback_reply'),
                'extracted_symptoms' => [],
                'extraction_confidence' => 0.0,
                'llm_ready_for_triage' => false,
                'raw_payload' => ['error' => 'OPENAI_API_KEY missing'],
            ];
        }

        $model = (string) config('services.openai.model', 'gpt-4o-mini');
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $isOpenRouter = str_contains($baseUrl, 'openrouter.ai');

        $messages = [];
        $messages[] = [
            'role' => 'system',
            'content' => $this->systemPrompt(),
        ];

        if (is_array($patientContext) && ! empty($patientContext)) {
            $messages[] = [
                'role' => 'system',
                'content' => $this->patientContextPrompt($patientContext),
            ];
        }

        // Add a strict reminder early (before history) to improve compliance.
        $messages[] = [
            'role' => 'system',
            'content' => $this->jsonOnlyReminderPrompt(),
        ];

        foreach (array_slice($history, -1 * (int) config('carequeue.chat.history_limit', 20)) as $turn) {
            $role = match ($turn['sender']) {
                'user' => 'user',
                'assistant' => 'assistant',
                default => 'system',
            };

            $messages[] = [
                'role' => $role,
                'content' => (string) $turn['content'],
            ];
        }

        // Ensure latest user message is present.
        if (empty($messages) || Arr::last($messages)['role'] !== 'user') {
            $messages[] = ['role' => 'user', 'content' => $userMessage];
        }

        $schema = [
            'name' => 'baymax_chat_turn',
            'schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'reply' => ['type' => 'string'],
                    'extracted_symptoms' => [
                        'type' => 'array',
                        'items' => ['type' => 'string'],
                    ],
                    'extraction_confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                    'llm_ready_for_triage' => ['type' => 'boolean'],
                ],
                'required' => ['reply', 'extracted_symptoms', 'extraction_confidence', 'llm_ready_for_triage'],
            ],
            'strict' => true,
        ];

        $payload = [
            'model' => $model,
            'temperature' => (float) config('carequeue.chat.temperature', 0.4),
            'messages' => $messages,
        ];

        // OpenRouter often ignores json_schema without a 400. json_object is more widely supported.
        $payload['response_format'] = $isOpenRouter
            ? ['type' => 'json_object']
            : ['type' => 'json_schema', 'json_schema' => $schema];

        $http = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout((int) config('carequeue.chat.timeout_seconds', 20))
            ->when(
                $isOpenRouter,
                function ($req) {
                    $referer = config('services.openai.openrouter.referer');
                    $title = config('services.openai.openrouter.title');

                    if ($referer) {
                        $req = $req->withHeaders(['HTTP-Referer' => (string) $referer]);
                    }
                    if ($title) {
                        $req = $req->withHeaders(['X-Title' => (string) $title]);
                    }

                    return $req;
                }
            );

        try {
            $resp = $http->post("{$baseUrl}/chat/completions", $payload);
        } catch (ConnectionException $e) {
            return [
                'reply' => (string) config('carequeue.chat.fallback_reply'),
                'extracted_symptoms' => [],
                'extraction_confidence' => 0.0,
                'llm_ready_for_triage' => false,
                'raw_payload' => [
                    'error' => 'LLM connection error (timeout/network)',
                    'message' => $e->getMessage(),
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'reply' => (string) config('carequeue.chat.fallback_reply'),
                'extracted_symptoms' => [],
                'extraction_confidence' => 0.0,
                'llm_ready_for_triage' => false,
                'raw_payload' => [
                    'error' => 'LLM unexpected error',
                    'message' => $e->getMessage(),
                ],
            ];
        }

        // Some OpenAI-compatible providers/models don't support json_schema response_format.
        if ($resp->status() === 400) {
            $bodyText = (string) $resp->body();
            if (str_contains($bodyText, 'response_format') || str_contains($bodyText, 'json_schema')) {
                $payloadFallback = $payload;
                unset($payloadFallback['response_format']);

                $payloadFallback['messages'][] = [
                    'role' => 'system',
                    'content' => 'Return ONLY JSON with keys: reply (string), extracted_symptoms (string[]), extraction_confidence (number 0-1), llm_ready_for_triage (boolean). No markdown.',
                ];

                $resp = $http->post("{$baseUrl}/chat/completions", $payloadFallback);
            }
        }

        if (! $resp->ok()) {
            return [
                'reply' => (string) config('carequeue.chat.fallback_reply'),
                'extracted_symptoms' => [],
                'extraction_confidence' => 0.0,
                'llm_ready_for_triage' => false,
                'raw_payload' => ['http_status' => $resp->status(), 'body' => $resp->json()],
            ];
        }

        $json = $resp->json();
        $content = data_get($json, 'choices.0.message.content');
        $contentText = $this->coerceContentToText($content);

        $decoded = $contentText !== '' ? $this->decodeJsonObject($contentText) : null;
        if (! is_array($decoded)) {
            Log::warning('BaymaxLlmService: parse_error (non-JSON content)', [
                'provider' => $isOpenRouter ? 'openrouter' : 'openai-compatible',
                'model' => $model,
                'content_type' => is_object($content) ? get_class($content) : gettype($content),
                'content_excerpt' => $contentText !== '' ? Str::limit($contentText, 400) : null,
            ]);

            // If we got usable text but not JSON, salvage it instead of always returning the canned fallback.
            // This prevents the UI from appearing "stuck" and still allows the conversation to proceed.
            if ($contentText !== '') {
                $heuristicSymptoms = $this->heuristicExtractSymptoms($userMessage);
                $heuristicConfidence = count($heuristicSymptoms) > 0 ? 0.35 : 0.0;

                return [
                    'reply' => $contentText,
                    'extracted_symptoms' => $heuristicSymptoms,
                    'extraction_confidence' => $heuristicConfidence,
                    'llm_ready_for_triage' => false,
                    'raw_payload' => [
                        'openai' => $json,
                        'parse_error' => true,
                        'content_excerpt' => Str::limit($contentText, 800),
                        'response_format_used' => $payload['response_format'] ?? null,
                    ],
                ];
            }

            return [
                'reply' => (string) config('carequeue.chat.fallback_reply'),
                'extracted_symptoms' => [],
                'extraction_confidence' => 0.0,
                'llm_ready_for_triage' => false,
                'raw_payload' => [
                    'openai' => $json,
                    'parse_error' => true,
                    'content_excerpt' => $contentText !== '' ? Str::limit($contentText, 800) : null,
                    'response_format_used' => $payload['response_format'] ?? null,
                ],
            ];
        }

        $decoded['raw_payload'] = ['openai' => $json];

        return [
            'reply' => (string) ($decoded['reply'] ?? config('carequeue.chat.fallback_reply')),
            'extracted_symptoms' => array_values(array_filter(array_map(fn ($s) => trim((string) $s), Arr::wrap($decoded['extracted_symptoms'] ?? [])))),
            'extraction_confidence' => (float) ($decoded['extraction_confidence'] ?? 0),
            'llm_ready_for_triage' => (bool) ($decoded['llm_ready_for_triage'] ?? false),
            'raw_payload' => $decoded['raw_payload'] ?? null,
        ];
    }

    /**
     * Attempt to decode a JSON object even if the model wrapped it in text/code fences.
     *
     * @return array<string, mixed>|null
     */
    private function decodeJsonObject(string $content): ?array
    {
        $trimmed = trim($content);

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // ```json ... ``` fences
        if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/i', $content, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        // Any JSON object substring
        $first = strpos($content, '{');
        $last = strrpos($content, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $candidate = substr($content, $first, $last - $first + 1);
            $decoded = json_decode($candidate, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function jsonOnlyReminderPrompt(): string
    {
        return implode("\n", [
            'IMPORTANT: Reply with ONLY a single JSON object (no markdown, no code fences).',
            'Example:',
            '{"reply":"...","extracted_symptoms":["fever"],"extraction_confidence":0.8,"llm_ready_for_triage":true}',
        ]);
    }

    /**
     * OpenRouter/OpenAI-compatible providers may return message.content as a string or as an array of parts.
     */
    private function coerceContentToText(mixed $content): string
    {
        if (is_string($content)) {
            return trim($content);
        }

        if (is_array($content)) {
            $parts = [];
            foreach ($content as $part) {
                if (is_string($part)) {
                    $parts[] = $part;
                    continue;
                }

                if (is_array($part)) {
                    // Common shapes: {type: 'text', text: '...'}
                    if (isset($part['text']) && is_string($part['text'])) {
                        $parts[] = $part['text'];
                        continue;
                    }
                    if (isset($part['content']) && is_string($part['content'])) {
                        $parts[] = $part['content'];
                        continue;
                    }
                }
            }

            $joined = trim(implode("\n", array_values(array_filter(array_map('trim', $parts), fn ($s) => $s !== ''))));
            if ($joined !== '') {
                return $joined;
            }

            // Last resort: try JSON encoding to preserve any embedded text.
            $encoded = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return is_string($encoded) ? trim($encoded) : '';
        }

        return '';
    }

    /**
     * Minimal deterministic extraction when the provider returns non-JSON output.
     * Keeps the system usable even if structured output is not honored by the model.
     *
     * @return array<int, string>
     */
    private function heuristicExtractSymptoms(string $userMessage): array
    {
        $text = Str::lower($userMessage);

        $keywords = (array) config('carequeue.chat.medical_keywords', []);
        $found = [];

        foreach ($keywords as $kw) {
            $kw = trim(Str::lower((string) $kw));
            if ($kw === '') {
                continue;
            }

            if (str_contains($text, $kw)) {
                $found[$kw] = true;
            }
        }

        // A tiny extra heuristic for common phrasing.
        if (str_contains($text, 'heart') && str_contains($text, 'pain')) {
            $found['chest pain'] = true;
        }

        return array_keys($found);
    }

    private function systemPrompt(): string
    {
        $persona = (string) config('carequeue.chat.persona_name', 'Baymax');
        $nonMedicalReply = (string) config('carequeue.chat.non_medical_reply');

        return implode("\n", [
            "You are {$persona}, a healthcare triage assistant in a chat.",
            "Your job is ONLY to: (1) ask clarifying questions about symptoms, (2) extract structured symptom phrases, and (3) give basic first-aid / self-care guidance that is low-risk.",
            "You MUST NOT: diagnose conditions, prescribe medications, give medical certainty, or select doctors/specialties.",
            "If symptoms suggest an emergency, advise contacting local emergency services immediately.",
            "The user may write in Filipino or any other language.",
            "Reply in the user's language.",
            "Always stay medical-focused; if the user asks non-medical questions, reply exactly with: {$nonMedicalReply}",
            "Output MUST be valid JSON matching the provided schema.",
            "Extraction rules:",
            "- extracted_symptoms: short symptom phrases (e.g., 'chest tightness', 'shortness of breath', 'fever').",
            "- extracted_symptoms MUST be in English (translate/normalize if the user wrote in another language).",
            "- Do not include diagnoses (e.g., 'heart attack').",
            "- extraction_confidence: 0-1 for extraction confidence.",
            "- llm_ready_for_triage: true only if enough symptom detail has been collected to route to a doctor.",
            "- Context matters: if the user explicitly states that a symptom has an emotional, psychological, or figurative cause (e.g., 'heartache from a breakup', 'I feel sad'), extract the PSYCHOLOGICAL symptom instead of the physical one (e.g., 'emotional distress', 'grief', 'sadness').",
            "- Do NOT extract cardiac or physical symptoms for figurative or emotionally-attributed complaints. 'Heartache due to emotional reasons', 'heartbreak', or 'my heart hurts from stress' → extract 'emotional distress', NOT 'chest pain'.",
            "- When the cause of a physical-sounding complaint is ambiguous (not clearly stated as physical or emotional), ask one clarifying question before extracting: is the discomfort physical (e.g., tightness or pressure in the chest) or emotional (e.g., sadness, grief)?",
        ]);
    }

    /**
     * @param array<string, mixed> $ctx
     */
    private function patientContextPrompt(array $ctx): string
    {
        // Keep the prompt small and deterministic; this is context only.
        $json = json_encode($ctx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return implode("\n", [
            'Patient context (use to tailor questions; do NOT repeat verbatim unless asked):',
            $json ?: '{}',
            'If the patient is a minor, prefer caregiver/guardian-friendly questions.',
        ]);
    }

    private function looksMedical(string $text): bool
    {
        $text = Str::lower($text);

        $keywords = config('carequeue.chat.medical_keywords', []);
        foreach ($keywords as $kw) {
            if ($kw !== '' && str_contains($text, Str::lower((string) $kw))) {
                return true;
            }
        }

        // If it contains a body part word, treat as medical.
        foreach (['pain', 'hurt', 'ache', 'fever', 'cough', 'vomit', 'nausea', 'dizzy', 'rash', 'blood', 'breath', 'chest', 'head', 'stomach'] as $kw) {
            if (str_contains($text, $kw)) {
                return true;
            }
        }

        return false;
    }
}

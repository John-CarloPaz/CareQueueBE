<?php

namespace Tests\Unit;

use App\Services\Chat\Llm\BaymaxLlmService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BaymaxLlmServiceTest extends TestCase
{
    public function test_parses_json_when_content_is_array(): void
    {
        config()->set('services.openai.api_key', 'test-key');
        config()->set('services.openai.model', 'openai/gpt-oss-120b:free');
        config()->set('services.openai.base_url', 'https://openrouter.ai/api/v1');

        $json = json_encode([
            'reply' => 'How long have you had the fever? Do you have cough or sore throat?'
                ,
            'extracted_symptoms' => ['fever'],
            'extraction_confidence' => 0.8,
            'llm_ready_for_triage' => false,
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => [
                                ['type' => 'text', 'text' => $json],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(BaymaxLlmService::class);

        $result = $service->respond('I have fever', history: [], patientContext: null);

        $this->assertSame('How long have you had the fever? Do you have cough or sore throat?', $result['reply']);
        $this->assertSame(['fever'], $result['extracted_symptoms']);
        $this->assertSame(0.8, $result['extraction_confidence']);
        $this->assertFalse($result['llm_ready_for_triage']);
    }

    public function test_salvages_plain_text_when_json_parse_fails(): void
    {
        config()->set('services.openai.api_key', 'test-key');
        config()->set('services.openai.model', 'openai/gpt-oss-120b:free');
        config()->set('services.openai.base_url', 'https://openrouter.ai/api/v1');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => [
                                ['type' => 'text', 'text' => 'Please describe where the pain is and how severe it is (0-10).'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(BaymaxLlmService::class);

        $result = $service->respond('I have chest pain', history: [], patientContext: null);

        $this->assertSame('Please describe where the pain is and how severe it is (0-10).', $result['reply']);
        $this->assertContains('pain', $result['extracted_symptoms']);
        $this->assertContains('chest', $result['extracted_symptoms']);
        $this->assertSame(false, $result['llm_ready_for_triage']);
    }
}

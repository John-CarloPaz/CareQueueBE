<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Office;
use App\Models\Patient;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatMessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite is not available in this environment.');
        }

        parent::setUp();
    }

    public function test_chat_message_requires_auth(): void
    {
        $this->postJson('/api/chat/message', [
            'session_id' => 'abc123',
            'message' => 'I have a headache',
        ])->assertStatus(401);
    }

    public function test_chat_message_persists_and_can_route_doctor_when_forced(): void
    {
        config()->set('services.openai.api_key', 'test-key');
        config()->set('services.openai.model', 'gpt-4o-mini');

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'reply' => 'Can you tell me how long you have had the chest tightness?',
                                'extracted_symptoms' => ['chest tightness', 'shortness of breath'],
                                'extraction_confidence' => 0.9,
                                'llm_ready_for_triage' => true,
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        Patient::query()->create([
            'user_id' => $user->id,
            'code' => 'PAT-00001',
            'first_name' => 'Pat',
            'last_name' => 'Ient',
            'gender' => 'Other',
        ]);

        $hospital = Hospital::query()->create(['name' => 'Test Hospital']);
        $office = Office::query()->create(['name' => 'Test Office']);

        $cardiology = Specialization::query()->create(['name' => 'Cardiology']);
        Specialization::query()->create(['name' => 'Internal Medicine']);

        Doctor::query()->create([
            'code' => 'DR-00001',
            'first_name' => 'Doc',
            'last_name' => 'Tor',
            'gender' => 'Other',
            'specialization_id' => $cardiology->id,
            'hospital_id' => $hospital->id,
            'office_id' => $office->id,
            'status' => 'IN',
        ]);

        Sanctum::actingAs($user);

        $resp = $this->postJson('/api/chat/message', [
            'session_id' => 'abc123',
            'message' => 'I feel tightness in my chest when walking',
            'find_doctor' => true,
        ]);

        $resp->assertOk();

        $resp->assertJsonPath('session_id', 'abc123');
        $resp->assertJsonPath('is_ready_for_triage', true);
        $resp->assertJsonPath('triage.recommended_doctors.0.hospital', 'Test Hospital');
        $resp->assertJsonPath('triage.recommended_doctors.0.specialty', 'Cardiology');
    }
}

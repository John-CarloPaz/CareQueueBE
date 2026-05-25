<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->enum('sender', ['user', 'assistant', 'system']);
            $table->text('content');
            $table->jsonb('raw_payload')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('conversation_id');
        });

        Schema::create('ai_triage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->jsonb('symptoms');
            $table->foreignId('predicted_specialization_id')->nullable()->constrained('specializations')->nullOnDelete();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->jsonb('recommended_doctor_ids')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_triage_events');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};

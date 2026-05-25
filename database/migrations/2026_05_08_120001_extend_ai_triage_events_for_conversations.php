<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_triage_events', function (Blueprint $table) {
            $table->foreignId('conversation_id')
                ->nullable()
                ->after('patient_id')
                ->constrained('ai_conversations')
                ->nullOnDelete();

            $table->string('trigger_reason', 30)->nullable()->after('symptoms');
            $table->jsonb('matched_specializations')->nullable()->after('trigger_reason');
            $table->boolean('fallback_used')->default(false)->after('matched_specializations');

            $table->index('conversation_id');
        });
    }

    public function down(): void
    {
        Schema::table('ai_triage_events', function (Blueprint $table) {
            $table->dropIndex(['conversation_id']);
            $table->dropConstrainedForeignId('conversation_id');
            $table->dropColumn(['trigger_reason', 'matched_specializations', 'fallback_used']);
        });
    }
};

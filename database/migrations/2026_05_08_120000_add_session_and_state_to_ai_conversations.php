<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->string('session_id', 64)->nullable()->unique();
            $table->jsonb('collected_symptoms')->nullable();
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->boolean('is_ready_for_triage')->default(false);
            $table->timestampTz('last_triaged_at')->nullable();

            $table->index(['patient_id', 'session_id']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->dropIndex(['patient_id', 'session_id']);
            $table->dropUnique(['session_id']);
            $table->dropColumn([
                'session_id',
                'collected_symptoms',
                'confidence_score',
                'is_ready_for_triage',
                'last_triaged_at',
            ]);
        });
    }
};

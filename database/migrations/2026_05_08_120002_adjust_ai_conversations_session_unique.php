<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            // Make session IDs unique per patient (not globally) to avoid cross-user collisions.
            $table->dropUnique(['session_id']);
            $table->unique(['patient_id', 'session_id']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->dropUnique(['patient_id', 'session_id']);
            $table->unique('session_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── patients ──────────────────────────────────────────────────────────
        // Walk-in patients have no user account, so both user_id and code must
        // be nullable. user_id unique constraint is preserved (NULLs don't
        // conflict with each other in SQL).
        Schema::table('patients', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('code', 20)->nullable()->change();
        });

        // ── appointments ─────────────────────────────────────────────────────
        // PostgreSQL keeps the enum check constraint even after changing to string.
        DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_status_check');

        Schema::table('appointments', function (Blueprint $table) {
            // code is auto-generated in a model observer after the record is
            // created, so it starts nullable and is filled before any response.
            $table->string('code', 20)->nullable()->change();

            // Rename the default status value; 'waiting' becomes 'pending' to
            // match the frontend contract.
            $table->string('status')->default('pending')->change();

            // Tracks whether the appointment was booked for an existing patient
            // or a new walk-in.
            $table->string('patient_type', 20)->nullable()->default('existing')->after('patient_id');
        });

        // Migrate existing 'waiting' rows to 'pending'.
        DB::table('appointments')->where('status', 'waiting')->update(['status' => 'pending']);
    }

    public function down(): void
    {
        DB::table('appointments')->where('status', 'pending')->update(['status' => 'waiting']);

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('patient_type');
            $table->string('status')->default('waiting')->change();
            $table->string('code', 20)->nullable(false)->change();
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->string('code', 20)->nullable(false)->change();
        });
    }
};

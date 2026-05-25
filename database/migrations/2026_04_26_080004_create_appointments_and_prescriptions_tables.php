<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();

            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();

            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->enum('status', ['waiting', 'approved', 'cancelled', 'arrived', 'completed'])->default('waiting');

            $table->text('condition_notes')->nullable();
            $table->text('note')->nullable();

            $table->jsonb('patient_snapshot')->nullable();
            $table->jsonb('doctor_snapshot')->nullable();

            $table->timestampsTz();

            $table->index(['doctor_id', 'appointment_date']);
            $table->index(['patient_id', 'appointment_date']);
            $table->index('status');
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();

            $table->string('medication');
            $table->string('dosage')->nullable();
            $table->text('instructions')->nullable();
            $table->string('prescribed_by')->nullable();
            $table->date('prescribed_date');

            $table->timestampTz('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('appointments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code', 20)->unique();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('name_extension')->nullable();

            $table->enum('gender', ['Male', 'Female', 'Other']);
            $table->date('date_of_birth')->nullable();
            $table->string('religion')->nullable();
            $table->enum('civil_status', ['Single', 'Married', 'Widowed', 'Separated'])->nullable();

            $table->string('landline')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();

            $table->foreignId('specialization_id')->nullable()->constrained('specializations');
            $table->string('sub_specialization')->nullable();

            $table->foreignId('hospital_id')->constrained('hospitals');
            $table->foreignId('office_id')->constrained('offices');

            $table->string('license_number')->nullable();
            $table->integer('years_experience')->nullable();
            $table->string('medical_school')->nullable();

            $table->enum('status', ['IN', 'OUT'])->default('IN');
            $table->string('photo_url')->nullable();

            $table->timestampsTz();
        });

        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->smallInteger('day_of_week');
            $table->time('time_slot');
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['doctor_id', 'day_of_week', 'time_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedules');
        Schema::dropIfExists('doctors');
    }
};

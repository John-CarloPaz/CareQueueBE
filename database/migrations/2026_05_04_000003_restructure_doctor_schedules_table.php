<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_schedules', function (Blueprint $table) {
            $table->dropUnique('doctor_schedules_doctor_id_day_of_week_time_slot_unique');
            $table->dropColumn('time_slot');

            $table->time('start_time')->after('day_of_week');
            $table->time('end_time')->after('start_time');
            $table->unsignedSmallInteger('max_patients')->default(20)->after('end_time');
            $table->boolean('is_active')->default(true)->after('max_patients');
            $table->timestampTz('updated_at')->nullable()->after('created_at');

            $table->unique(['doctor_id', 'day_of_week', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::table('doctor_schedules', function (Blueprint $table) {
            $table->dropUnique('doctor_schedules_doctor_id_day_of_week_start_time_unique');
            $table->dropColumn(['start_time', 'end_time', 'max_patients', 'is_active', 'updated_at']);

            $table->time('time_slot')->after('day_of_week');
            $table->unique(['doctor_id', 'day_of_week', 'time_slot']);
        });
    }
};

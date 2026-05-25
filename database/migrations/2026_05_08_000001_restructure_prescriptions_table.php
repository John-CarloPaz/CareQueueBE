<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            // Unique prescription code (RX-{id})
            $table->string('code', 20)->unique()->after('id');

            // Drop old flat columns
            $table->dropColumn(['medication', 'dosage', 'instructions']);

            // Clinical fields
            $table->string('diagnosis')->nullable()->after('doctor_id');
            $table->jsonb('medicines')->after('diagnosis');   // array of medicine objects
            $table->jsonb('vital_signs')->nullable()->after('medicines');
            $table->text('allergy_notes')->nullable()->after('vital_signs');
            $table->date('follow_up_date')->nullable()->after('allergy_notes');
            $table->text('notes')->nullable()->after('follow_up_date');
            $table->enum('status', ['active', 'dispensed', 'expired'])->default('active')->after('notes');

            $table->index('doctor_id');
            $table->index('patient_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn([
                'code', 'diagnosis', 'medicines', 'vital_signs',
                'allergy_notes', 'follow_up_date', 'notes', 'status',
            ]);

            $table->string('medication')->after('doctor_id');
            $table->string('dosage')->nullable()->after('medication');
            $table->text('instructions')->nullable()->after('dosage');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('recipient_role', ['admin', 'doctor', 'patient'])->nullable()->index();

            $table->string('title');
            $table->text('body');
            $table->string('type')->nullable();

            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();

            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('recipient_user_id');
            $table->index('appointment_id');
        });

        Schema::create('sms_blast_history', function (Blueprint $table) {
            $table->id();
            $table->string('sender');
            $table->text('message');

            $table->integer('recipient_count');
            $table->integer('sent_count');
            $table->integer('failed_count');

            $table->enum('status', ['sent', 'scheduled', 'failed']);
            $table->timestampTz('scheduled_at')->nullable();
            $table->timestampTz('sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_blast_history');
        Schema::dropIfExists('notifications');
    }
};

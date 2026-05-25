<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('guardian_mobile', 20)->nullable()->after('note');
            $table->string('guardian_email', 255)->nullable()->after('guardian_mobile');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['guardian_mobile', 'guardian_email']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('specializations', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->timestampTz('updated_at')->nullable()->after('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('specializations', function (Blueprint $table) {
            $table->dropColumn(['description', 'updated_at']);
        });
    }
};

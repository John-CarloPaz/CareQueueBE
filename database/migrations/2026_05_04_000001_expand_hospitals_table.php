<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hospitals', function (Blueprint $table) {
            $table->string('street')->nullable()->after('name');
            $table->string('barangay')->nullable()->after('street');
            $table->string('city')->nullable()->after('barangay');
            $table->string('province')->nullable()->after('city');
            $table->string('zip_code', 10)->nullable()->after('province');
            $table->string('phone', 30)->nullable()->after('zip_code');
            $table->string('email')->nullable()->after('phone');
            $table->string('website')->nullable()->after('email');
            $table->enum('type', ['Public', 'Private', 'Government'])->default('Private')->after('website');
            $table->timestampTz('updated_at')->nullable()->after('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('hospitals', function (Blueprint $table) {
            $table->dropColumn(['street', 'barangay', 'city', 'province', 'zip_code', 'phone', 'email', 'website', 'type', 'updated_at']);
        });
    }
};

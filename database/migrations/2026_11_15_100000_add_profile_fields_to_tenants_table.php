<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * "logo" (the pharmacy photo) already exists on tenants.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('purchasing_manager_name')->nullable()->after('owner_name');
            $table->string('governorate')->nullable()->after('purchasing_manager_name');
            $table->string('area')->nullable()->after('governorate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['purchasing_manager_name', 'governorate', 'area']);
        });
    }
};

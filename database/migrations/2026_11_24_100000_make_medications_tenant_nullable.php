<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * tenant_id NULL = a medication added by the admin that every pharmacy can use.
     */
    public function up(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Shared medications have no pharmacy, they cannot exist in the old shape
        \Illuminate\Support\Facades\DB::table('medications')->whereNull('tenant_id')->delete();

        Schema::table('medications', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable(false)->change();
        });
    }
};

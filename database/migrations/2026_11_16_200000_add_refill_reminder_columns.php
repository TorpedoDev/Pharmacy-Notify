<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            // prescription | refill_reminder
            $table->string('type', 30)->default('prescription')->after('patient_id');
        });

        Schema::table('patient_treatments', function (Blueprint $table) {
            // The next_refill_date this treatment was already reminded about (so it is reminded once per cycle)
            $table->date('last_reminded_for')->nullable()->after('next_refill_date');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', fn (Blueprint $table) => $table->dropColumn('type'));
        Schema::table('patient_treatments', fn (Blueprint $table) => $table->dropColumn('last_reminded_for'));
    }
};

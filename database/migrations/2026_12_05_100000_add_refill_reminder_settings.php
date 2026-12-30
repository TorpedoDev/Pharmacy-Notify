<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Pharmacy settings: send refill reminders at all, and how many days before the medication runs out.
            $table->boolean('refill_reminder_enabled')->default(true);
            $table->unsignedTinyInteger('refill_reminder_days_before')->default(2);
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            // Treatments covered by a refill reminder, so a failed send can be tried again.
            $table->json('treatment_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', fn (Blueprint $t) => $t->dropColumn('treatment_ids'));
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn(['refill_reminder_enabled', 'refill_reminder_days_before']));
    }
};

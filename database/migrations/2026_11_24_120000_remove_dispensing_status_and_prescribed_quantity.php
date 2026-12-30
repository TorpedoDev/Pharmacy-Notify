<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A saved prescription is considered dispensed, so the dispensing module, the prescription
 * status and the (unused) prescribed quantity are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('dispensation_items');
        Schema::dropIfExists('dispensations');

        if (Schema::hasColumn('prescriptions', 'status')) {
            Schema::table('prescriptions', fn (Blueprint $t) => $t->dropColumn('status'));
        }
        if (Schema::hasColumn('prescription_items', 'prescribed_quantity')) {
            Schema::table('prescription_items', fn (Blueprint $t) => $t->dropColumn('prescribed_quantity'));
        }
        if (Schema::hasColumn('patient_treatments', 'quantity_per_cycle')) {
            Schema::table('patient_treatments', fn (Blueprint $t) => $t->dropColumn('quantity_per_cycle'));
        }
    }

    public function down(): void
    {
        Schema::table('patient_treatments', fn (Blueprint $t) => $t->decimal('quantity_per_cycle', 10, 2)->default(0));
        Schema::table('prescription_items', fn (Blueprint $t) => $t->decimal('prescribed_quantity', 10, 2)->default(0));
        Schema::table('prescriptions', fn (Blueprint $t) => $t->enum('status', ['pending', 'partially_dispensed', 'fully_dispensed', 'cancelled'])->default('pending'));

        Schema::create('dispensations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('prescription_id')->nullable()->constrained('prescriptions')->cascadeOnDelete();
            $table->dateTime('dispensed_at')->useCurrent();
            $table->enum('type', ['prescription', 'refill', 'walk_in']);
            $table->enum('status', ['completed', 'cancelled'])->default('completed');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('dispensation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispensation_id')->constrained('dispensations')->cascadeOnDelete();
            $table->foreignId('prescription_item_id')->nullable()->constrained('prescription_items')->nullOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->decimal('quantity');
            $table->timestamps();
        });
    }
};

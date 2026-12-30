<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('expiring_listings', function (Blueprint $table) {
            $table->id();
            // The pharmacy that is selling the medication
            $table->foreignId("tenant_id")->constrained("tenants")->cascadeOnDelete();
            $table->string("medication_name");
            // Normal (original) price of one unit
            $table->decimal("original_price", 10, 2);
            // Discounted price of one unit offered to other pharmacies
            $table->decimal("sale_price", 10, 2);
            // Quantity still available for sale
            $table->unsignedInteger("quantity");
            $table->date("expiry_date");
            $table->enum("status", ["active", "sold_out", "cancelled"])->default("active");
            $table->foreignId("created_by")->nullable()->constrained("users")->nullOnDelete();
            $table->timestamps();

            $table->index(["status", "expiry_date"]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expiring_listings');
    }
};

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
        Schema::create('marketplace_orders', function (Blueprint $table) {
            $table->id();
            // Keep the order even if the listing is deleted later
            $table->foreignId("expiring_listing_id")->nullable()->constrained("expiring_listings")->nullOnDelete();
            $table->foreignId("buyer_tenant_id")->constrained("tenants")->cascadeOnDelete();
            $table->foreignId("seller_tenant_id")->constrained("tenants")->cascadeOnDelete();
            // Snapshot of the listing at order time
            $table->string("medication_name");
            $table->decimal("unit_price", 10, 2);
            $table->unsignedInteger("quantity");
            $table->decimal("total_price", 12, 2);
            $table->date("expiry_date");
            $table->enum("status", ["pending", "confirmed", "rejected", "delivered", "cancelled"])->default("pending");
            $table->text("note")->nullable();
            $table->foreignId("ordered_by")->nullable()->constrained("users")->nullOnDelete();
            $table->timestamps();

            $table->index("status");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketplace_orders');
    }
};

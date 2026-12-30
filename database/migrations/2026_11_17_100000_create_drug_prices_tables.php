<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per file the admin uploads (daily price update)
        Schema::create('drug_price_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('file_name');
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('added')->default(0);
            $table->unsignedInteger('changed')->default(0);
            $table->unsignedInteger('unchanged')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->timestamps();
        });

        // Shared price list, the same for every pharmacy (not tenant based)
        Schema::create('drug_prices', function (Blueprint $table) {
            $table->id();
            // Lower-cased English name, how the same drug is recognised from one file to the next
            $table->string('name_key')->unique();
            $table->string('name');
            $table->text('name_ar')->nullable();
            $table->decimal('current_price', 12, 2);
            $table->decimal('previous_price', 12, 2)->nullable();
            // Date of the last price change (from the file)
            $table->date('price_changed_at')->nullable();
            $table->foreignId('last_update_id')->nullable()->constrained('drug_price_updates')->nullOnDelete();
            $table->timestamps();

            $table->index('price_changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_prices');
        Schema::dropIfExists('drug_price_updates');
    }
};

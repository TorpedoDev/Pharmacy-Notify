<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Monthly WhatsApp messages included in a plan. NULL = unlimited.
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('monthly_messages')->nullable();
        });

        // Extra message packs the pharmacies can buy.
        Schema::create('message_packs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('messages');
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('validity_months')->nullable(); // NULL = never expires
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Message balance of a pharmacy: one row per purchase or gift.
        Schema::create('message_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('message_pack_id')->nullable()->constrained('message_packs')->nullOnDelete();
            $table->foreignId('subscription_payment_id')->nullable()->constrained('subscription_payments')->nullOnDelete();
            $table->string('source', 20); // purchase | gift
            $table->unsignedInteger('total');
            $table->unsignedInteger('remaining');
            $table->dateTime('expires_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'remaining']);
        });

        // A payment is either for a plan or for a message pack.
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('message_pack_id')->nullable();
        });
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->change();
        });

        // What a message was charged to, so a failed message can be given back.
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->string('charged_from', 12)->nullable(); // plan | credit | unlimited
            $table->unsignedBigInteger('charged_credit_id')->nullable();
            $table->dateTime('charged_at')->nullable();
            $table->index(['tenant_id', 'charged_from', 'charged_at']);
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'charged_from', 'charged_at']);
            $table->dropColumn(['charged_from', 'charged_credit_id', 'charged_at']);
        });
        Schema::table('subscription_payments', fn (Blueprint $t) => $t->dropColumn('message_pack_id'));
        Schema::dropIfExists('message_credits');
        Schema::dropIfExists('message_packs');
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('monthly_messages'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('is_trial')->default(false)->after('end_at');
        });

        // Until now nothing blocked a pharmacy without a subscription. Now that
        // access depends on an active subscription, give every existing tenant
        // that has never had one a trial so nobody is locked out on deploy.
        $plan = DB::table('plans')->where('is_active', true)->orderBy('price')->first();

        if (! $plan) {
            return;
        }

        $start = now()->startOfDay();
        $end = $start->copy()->addDays((int) config('billing.trial_days', 14));

        $tenantIds = DB::table('tenants')
            ->whereNotIn('id', DB::table('subscriptions')->select('tenant_id'))
            ->pluck('id');

        foreach ($tenantIds as $tenantId) {
            DB::table('subscriptions')->insert([
                'tenant_id' => $tenantId,
                'plan_id' => $plan->id,
                'start_at' => $start->toDateString(),
                'end_at' => $end->toDateString(),
                'is_trial' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('is_trial');
        });
    }
};

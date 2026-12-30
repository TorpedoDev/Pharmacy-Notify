<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\PharmacySignupRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Public signup from the landing page: pharmacy + first user + free trial,
 * then straight into the dashboard.
 */
class PharmacyRegistrationController extends Controller
{
    public function store(PharmacySignupRequest $request, SubscriptionService $subscriptions)
    {
        $data = $request->validated();

        $plan = Plan::where('is_active', true)->findOrFail($data['plan_id']);

        $logoPath = $request->hasFile('logo')
            ? $request->file('logo')->store('tenants', 'public')
            : null;

        try {
            $user = DB::transaction(function () use ($data, $plan, $logoPath, $subscriptions) {
                $tenant = Tenant::create([
                    'name' => $data['pharmacy_name'],
                    'purchasing_manager_name' => $data['purchasing_manager_name'],
                    'phone' => $data['phone'],
                    'governorate' => $data['governorate'],
                    'area' => $data['area'],
                    'logo' => $logoPath,
                ]);

                $user = User::create([
                    'name' => $data['purchasing_manager_name'],
                    'email' => $data['email'],
                    'password' => $data['password'], // hashed by the User model cast
                    'tenant_id' => $tenant->id,
                ]);

                $subscriptions->startTrial($tenant, $plan);

                return $user;
            });
        } catch (Throwable $e) {
            // Do not leave an orphan photo behind when the signup fails.
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }

            throw $e;
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with(
            'success',
            __('custom.Welcome! Your :days days free trial has started', ['days' => config('billing.trial_days')])
        );
    }
}

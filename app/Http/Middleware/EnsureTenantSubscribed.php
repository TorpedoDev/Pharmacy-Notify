<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a pharmacy user in only while the pharmacy has an active subscription
 * (free trial or paid). Everything else is sent to the billing page.
 */
class EnsureTenantSubscribed
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->user()->tenant;

        if (! $tenant->hasActiveSubscription()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('custom.Your subscription has ended, please renew to continue'),
                ], 403);
            }

            return redirect()->route('billing.index')
                ->with('error', __('custom.Your subscription has ended, please renew to continue'));
        }

        return $next($request);
    }
}

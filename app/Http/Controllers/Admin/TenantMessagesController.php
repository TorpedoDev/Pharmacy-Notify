<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\WhatsAppMessage;
use App\Services\MessageQuota;
use Illuminate\Http\Request;

/**
 * A pharmacy's message balance for the admin: usage, credits, and gifting messages.
 */
class TenantMessagesController extends Controller
{
    public function show(Tenant $tenant, MessageQuota $quota)
    {
        $summary = $quota->summary($tenant);
        $credits = $tenant->messageCredits()->with('pack')->latest()->limit(30)->get();
        $sentThisMonth = WhatsAppMessage::where('tenant_id', $tenant->id)->where('status', 'sent')
            ->where('created_at', '>=', now()->startOfMonth())->count();

        return view('admin.tenants.messages', compact('tenant', 'summary', 'credits', 'sentThisMonth'));
    }

    public function grant(Request $request, Tenant $tenant, MessageQuota $quota)
    {
        $data = $request->validate([
            'messages' => ['required', 'integer', 'min:1', 'max:1000000'],
            'validity_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'note' => ['nullable', 'string', 'max:190'],
        ], [
            'messages.required' => __('custom.Please enter the number of messages'),
            'messages.integer' => __('custom.Please enter the number of messages'),
            'messages.min' => __('custom.Please enter the number of messages'),
        ]);

        $quota->grant(
            $tenant, (int) $data['messages'], 'gift', null,
            ! empty($data['validity_months']) ? now()->addMonthsNoOverflow((int) $data['validity_months']) : null,
            null, $data['note'] ?? null
        );

        return redirect()->route('admin.tenants.messages', $tenant)->with('success', __('custom.Messages added to the pharmacy'));
    }
}

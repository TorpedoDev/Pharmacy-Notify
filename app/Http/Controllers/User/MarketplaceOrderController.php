<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceOrder;
use App\Services\MarketplaceOrderService;
use Illuminate\Http\Request;

/**
 * Orders of the pharmacy: incoming (as seller) and outgoing (as buyer).
 */
class MarketplaceOrderController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth("web")->user()->tenant_id;
        $type = $request->query('type') === 'outgoing' ? 'outgoing' : 'incoming';

        $orders = MarketplaceOrder::query()
            ->with(['buyer', 'seller'])
            ->where($type === 'incoming' ? 'seller_tenant_id' : 'buyer_tenant_id', $tenantId)
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('user.marketplace-orders.partials.table', compact('orders', 'type'))->render();
        }

        $pendingIncoming = MarketplaceOrder::where('seller_tenant_id', $tenantId)->where('status', 'pending')->count();

        return view("user.marketplace-orders.index", compact("orders", "type", "pendingIncoming"));
    }

    /**
     * Seller: confirm / reject / mark delivered.  Buyer: cancel.
     */
    public function updateStatus(Request $request, MarketplaceOrder $order, MarketplaceOrderService $service)
    {
        $request->validate([
            'status' => ['required', 'in:confirmed,rejected,delivered,cancelled'],
        ]);

        $tenantId = auth("web")->user()->tenant_id;
        $status = $request->status;

        $isSeller = $order->seller_tenant_id === $tenantId;
        $isBuyer = $order->buyer_tenant_id === $tenantId;

        $allowed = match (true) {
            $isSeller => in_array($status, ['confirmed', 'rejected', 'delivered'], true),
            $isBuyer => $status === 'cancelled',
            default => false,
        };

        if (! $allowed) {
            return redirect()->back()->with("error", __("custom.This status change is not allowed"));
        }

        $service->changeStatus($order, $status);

        return redirect()->back()->with("success", __("custom.Order status updated"));
    }
}

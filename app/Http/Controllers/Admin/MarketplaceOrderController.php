<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceOrder;
use Illuminate\Http\Request;

/**
 * Read-only admin view of the orders placed between pharmacies.
 * The admin cannot accept, reject or change an order: only the pharmacies do.
 */
class MarketplaceOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = MarketplaceOrder::query()
            ->with(['buyer', 'seller'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($query) use ($search) {
                    $query->where('medication_name', 'like', '%' . $search . '%')
                        ->orWhereHas('buyer', fn ($q) => $q->where('name', 'like', '%' . $search . '%'))
                        ->orWhereHas('seller', fn ($q) => $q->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.marketplace-orders.partials.table', compact('orders'))->render();
        }

        return view("admin.marketplace-orders.index", compact("orders"));
    }

    public function show(MarketplaceOrder $order)
    {
        $order->load(['buyer', 'seller', 'orderedBy']);

        return view('admin.marketplace-orders.show', compact('order'));
    }
}

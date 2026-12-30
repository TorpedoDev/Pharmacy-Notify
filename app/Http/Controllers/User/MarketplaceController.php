<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\MarketplaceOrderRequest;
use App\Models\ExpiringListing;
use App\Models\Tenant;
use App\Support\Governorates;
use App\Services\MarketplaceOrderService;
use Illuminate\Http\Request;

/**
 * Browse listings of the other pharmacies and place an order.
 */
class MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $listings = ExpiringListing::query()
            ->with('tenant')
            ->available()
            ->where("tenant_id", "!=", auth("web")->user()->tenant_id)
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('medication_name', 'like', '%' . $request->search . '%');
            })
            ->when($request->filled('pharmacy'), fn ($query) => $query->where('tenant_id', (int) $request->pharmacy))
            ->when($request->filled('governorate'), function ($query) use ($request) {
                $query->whereHas('tenant', fn ($q) => $q->where('governorate', $request->governorate));
            })
            ->orderBy('expiry_date')
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return view('user.marketplace.partials.table', compact('listings'))->render();
        }

        // Pharmacies that currently offer something, for the "pharmacy" filter
        $pharmacies = Tenant::whereIn('id', ExpiringListing::available()
                ->where('tenant_id', '!=', auth('web')->user()->tenant_id)
                ->select('tenant_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        // Governorates of the pharmacies that currently offer something
        $governorates = collect(Governorates::options())->only(
            Tenant::whereIn('id', ExpiringListing::available()
                    ->where('tenant_id', '!=', auth('web')->user()->tenant_id)
                    ->select('tenant_id'))
                ->whereNotNull('governorate')
                ->distinct()
                ->pluck('governorate')
                ->all()
        );

        return view("user.marketplace.index", compact("listings", "pharmacies", "governorates"));
    }

    public function show(ExpiringListing $listing)
    {
        $listing->load('tenant');

        if ($listing->tenant_id == auth("web")->user()->tenant_id || ! $listing->isOrderable()) {
            return redirect()->route("marketplace.index")
                ->with("error", __("custom.This listing is no longer available"));
        }

        return view("user.marketplace.show", compact("listing"));
    }

    public function order(MarketplaceOrderRequest $request, ExpiringListing $listing, MarketplaceOrderService $service)
    {
        $user = auth("web")->user();

        $service->place(
            $listing,
            $user->tenant,
            $user,
            (int) $request->validated()['quantity'],
            $request->validated()['note'] ?? null
        );

        return redirect()->route("marketplace-orders.index", ['type' => 'outgoing'])
            ->with("success", __("custom.Your order has been sent to the pharmacy"));
    }
}

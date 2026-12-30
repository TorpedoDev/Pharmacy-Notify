<?php

namespace App\Services;

use App\Models\ExpiringListing;
use App\Models\MarketplaceOrder;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All the stock / status rules of the near-expiry marketplace live here,
 * so pharmacies and the admin dashboard behave exactly the same.
 */
class MarketplaceOrderService
{
    /**
     * Create a new pending order from $buyer on a listing.
     */
    public function place(ExpiringListing $listing, Tenant $buyer, User $user, int $quantity, ?string $note = null): MarketplaceOrder
    {
        return DB::transaction(function () use ($listing, $buyer, $user, $quantity, $note) {
            $listing = ExpiringListing::whereKey($listing->id)->lockForUpdate()->firstOrFail();

            if ($listing->tenant_id === $buyer->id) {
                throw ValidationException::withMessages([
                    'quantity' => __('custom.You cannot order from your own listing'),
                ]);
            }

            if (! $listing->isOrderable()) {
                throw ValidationException::withMessages([
                    'quantity' => __('custom.This listing is no longer available'),
                ]);
            }

            if ($quantity > $listing->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('custom.Requested quantity is more than available'),
                ]);
            }

            return MarketplaceOrder::create([
                'expiring_listing_id' => $listing->id,
                'buyer_tenant_id' => $buyer->id,
                'seller_tenant_id' => $listing->tenant_id,
                'medication_name' => $listing->medication_name,
                'unit_price' => $listing->sale_price,
                'quantity' => $quantity,
                'total_price' => $listing->sale_price * $quantity,
                'expiry_date' => $listing->expiry_date,
                'status' => 'pending',
                'note' => $note,
                'ordered_by' => $user->id,
            ]);
        });
    }

    /**
     * Move an order to a new status, keeping the listing stock in sync.
     *
     * - pending   -> confirmed : stock is reserved (quantity decreases)
     * - confirmed -> cancelled : stock is returned
     */
    public function changeStatus(MarketplaceOrder $order, string $newStatus): MarketplaceOrder
    {
        return DB::transaction(function () use ($order, $newStatus) {
            $order = MarketplaceOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->canTransitionTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => __('custom.This status change is not allowed'),
                ]);
            }

            $listing = $order->expiring_listing_id
                ? ExpiringListing::whereKey($order->expiring_listing_id)->lockForUpdate()->first()
                : null;

            if ($newStatus === 'confirmed') {
                if (! $listing || $listing->status === 'cancelled' || $listing->quantity < $order->quantity) {
                    throw ValidationException::withMessages([
                        'status' => __('custom.Not enough stock to confirm this order'),
                    ]);
                }

                $listing->quantity -= $order->quantity;
                $listing->status = $listing->quantity === 0 ? 'sold_out' : $listing->status;
                $listing->save();
            }

            if ($order->status === 'confirmed' && $newStatus === 'cancelled' && $listing) {
                $listing->quantity += $order->quantity;
                if ($listing->status === 'sold_out') {
                    $listing->status = 'active';
                }
                $listing->save();
            }

            $order->update(['status' => $newStatus]);

            return $order;
        });
    }
}

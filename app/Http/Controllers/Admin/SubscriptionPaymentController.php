<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Review the InstaPay payments pharmacies submit.
 */
class SubscriptionPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = SubscriptionPayment::query()
            ->with(['tenant', 'plan', 'pack'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', '%' . $search . '%')
                        ->orWhereHas('tenant', fn ($q) => $q->where('name', 'like', '%' . $search . '%')
                            ->orWhere('phone', 'like', '%' . $search . '%'));
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.payments.partials.table', compact('payments'))->render();
        }

        return view('admin.payments.index', compact('payments'));
    }

    public function approve(SubscriptionPayment $payment, SubscriptionService $service)
    {
        $service->approve($payment, auth('admin')->user());

        return redirect()->back()->with('success', $payment->message_pack_id ? __('custom.Payment approved and messages added') : __('custom.Payment approved and subscription activated'));
    }

    public function reject(Request $request, SubscriptionPayment $payment, SubscriptionService $service)
    {
        $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $service->reject($payment, auth('admin')->user(), $request->admin_note);

        return redirect()->back()->with('success', __('custom.Payment rejected'));
    }

    /**
     * Receipts live on the private disk, so they are streamed to admins only.
     */
    public function receipt(SubscriptionPayment $payment)
    {
        abort_unless(Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->response($payment->receipt_path);
    }
}

<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\DrugPrice;
use App\Models\DrugPriceUpdate;
use Illuminate\Http\Request;

/**
 * Read-only price list for pharmacies (the same list for everyone).
 */
class DrugPriceController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->search);

        $prices = DrugPrice::query()
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('name_ar', 'like', $like));
            })
            ->when($request->filter === 'changed', fn ($q) => $q->whereNotNull('price_changed_at'))
            ->when($request->filter === 'increase', fn ($q) => $q->whereColumn('current_price', '>', 'previous_price'))
            ->when($request->filter === 'decrease', fn ($q) => $q->whereColumn('current_price', '<', 'previous_price'))
            ->orderByRaw('price_changed_at is null')
            ->orderByDesc('price_changed_at')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $lastUpdate = DrugPriceUpdate::latest()->first();

        return view('user.drug-prices.index', compact('prices', 'lastUpdate'));
    }
}

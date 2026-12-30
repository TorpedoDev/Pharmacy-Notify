<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ExpiringListingRequest;
use App\Models\ExpiringListing;
use App\Models\Medication;
use App\Services\ListingImporter;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/**
 * The pharmacy's own near-expiry listings (what it offers for sale).
 */
class ExpiringListingController extends Controller
{
    public function index(Request $request)
    {
        $listings = ExpiringListing::query()
            ->where("tenant_id", auth("web")->user()->tenant_id)
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('medication_name', 'like', '%' . $request->search . '%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderBy('expiry_date')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('user.listings.partials.table', compact('listings'))->render();
        }

        return view("user.listings.index", compact("listings"));
    }

    public function create()
    {
        $medicationNames = $this->medicationNames();

        return view("user.listings.create", compact("medicationNames"));
    }

    public function store(ExpiringListingRequest $request)
    {
        $data = $request->validated();
        $data["status"] = "active";
        $data["tenant_id"] = auth("web")->user()->tenant_id;
        $data["created_by"] = auth("web")->user()->id;

        ExpiringListing::create($data);

        return redirect()->route("listings.index")->with("success", __("custom.Listing Added Successfully"));
    }

    public function importForm()
    {
        return view('user.listings.import');
    }

    public function import(Request $request, ListingImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'max:5120']]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            return back()->withErrors(['file' => __('custom.The file must be .xlsx or .csv')]);
        }

        $user = auth('web')->user();

        try {
            $result = $importer->import($file->getRealPath(), $extension, $user->tenant_id, $user->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['file' => __('custom.The file could not be read, make sure it is a valid Excel (.xlsx) or CSV file')]);
        }

        return redirect()->route('listings.import')->with('import_result', $result);
    }

    /** Sample file with the expected headers (CSV with BOM so Excel shows Arabic correctly). */
    public function template()
    {
        $rows = [
            [__('custom.Medication name'), __('custom.Expiry date'), __('custom.Price'), __('custom.Available quantity')],
            ['Panadol Extra 24 tablets', now()->addMonths(3)->format('d-m-Y'), '45.50', '30'],
            ['Augmentin 1g 14 tablets', now()->addMonths(2)->format('m/Y'), '120', '12'],
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '\\');
            }
            fclose($out);
        }, 'listings-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function edit(ExpiringListing $listing)
    {
        if ($listing->tenant_id != auth("web")->user()->tenant_id) {
            return redirect()->back()->with("error", __("custom.This item isn't exist"));
        }

        $medicationNames = $this->medicationNames();

        return view("user.listings.edit", compact("listing", "medicationNames"));
    }

    public function update(ExpiringListingRequest $request, ExpiringListing $listing)
    {
        if ($listing->tenant_id != auth("web")->user()->tenant_id) {
            return redirect()->back()->with("error", __("custom.This item isn't exist"));
        }

        $data = $request->validated();

        // A sold out listing becomes active again if quantity is added back
        if ($listing->status !== 'cancelled' && !isset($data['status'])) {
            $data['status'] = $data['quantity'] > 0 ? 'active' : 'sold_out';
        }

        $listing->update($data);

        return redirect()->route("listings.index")->with("success", __("custom.Listing Updated Successfully"));
    }

    public function destroy(ExpiringListing $listing)
    {
        if ($listing->tenant_id != auth("web")->user()->tenant_id) {
            return response()->json(["message" => __("custom.This item isn't exist")], 404);
        }

        $hasOpenOrders = $listing->orders()->whereIn('status', ['pending', 'confirmed'])->exists();

        if ($hasOpenOrders) {
            return response()->json([
                "message" => __("custom.This listing has open orders, finish or cancel them first"),
            ], 422);
        }

        $listing->delete();

        return response()->json([
            "message" => __("custom.Listing Deleted Successfully"),
        ]);
    }

    /**
     * Names from the pharmacy's own and shared medications, used as suggestions in the form.
     */
    private function medicationNames()
    {
        return Medication::visibleTo(auth("web")->user()->tenant_id)
            ->orderBy("name")
            ->pluck("name");
    }
}

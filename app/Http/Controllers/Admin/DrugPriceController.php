<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DrugPrice;
use App\Models\DrugPriceUpdate;
use App\Services\DrugPriceImporter;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/**
 * The admin uploads the daily price file; pharmacies see the result under "Drug prices".
 */
class DrugPriceController extends Controller
{
    public function index()
    {
        $updates = DrugPriceUpdate::with('admin')->latest()->limit(15)->get();
        $totalDrugs = DrugPrice::count();

        return view('admin.drug-prices.index', compact('updates', 'totalDrugs'));
    }

    public function store(Request $request, DrugPriceImporter $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            return back()->withErrors(['file' => __('custom.The file must be .xlsx or .csv')]);
        }

        try {
            $result = $importer->import($file->getRealPath(), $extension, $file->getClientOriginalName(), auth('admin')->id());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['file' => __('custom.The file could not be read, make sure it is a valid Excel (.xlsx) or CSV file')]);
        }

        $u = $result['update'];

        return redirect()->route('admin.drug-prices.index')
            ->with('success', __('custom.Update saved: :added added, :changed price changes, :unchanged unchanged, :skipped skipped', [
                'added' => $u->added, 'changed' => $u->changed, 'unchanged' => $u->unchanged, 'skipped' => $u->skipped,
            ]))
            ->with('import_errors', $result['errors']);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medication;
use App\Models\PatientTreatment;
use App\Models\PrescriptionItem;
use App\Services\MedicationImporter;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/**
 * Medications the admin adds for ALL pharmacies (they appear when a pharmacy writes a prescription).
 */
class MedicationController extends Controller
{
    public function index(Request $request)
    {
        $medications = Medication::shared()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.medications.index', [
            'medications' => $medications,
            'total' => Medication::shared()->count(),
        ]);
    }

    public function store(Request $request, MedicationImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'max:10240']]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            return back()->withErrors(['file' => __('custom.The file must be .xlsx or .csv')]);
        }

        try {
            $result = $importer->import($file->getRealPath(), $extension);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['file' => __('custom.The file could not be read, make sure it is a valid Excel (.xlsx) or CSV file')]);
        }

        return redirect()->route('admin.medications.index')
            ->with('success', __('custom.Import finished: :added added, :existing already existed, :skipped skipped', [
                'added' => $result['added'], 'existing' => $result['existing'], 'skipped' => $result['skipped'],
            ]))
            ->with('import_errors', $result['errors']);
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ([[__('custom.Medication name')], ['Panadol Extra 24 tablets'], ['Augmentin 1g 14 tablets']] as $row) {
                fputcsv($out, $row, ',', '"', '\\');
            }
            fclose($out);
        }, 'medications-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Medication $medication)
    {
        if (! $medication->isShared()) {
            abort(404);
        }

        $used = PrescriptionItem::where('medication_id', $medication->id)->exists()
            || PatientTreatment::where('medication_id', $medication->id)->exists();

        if ($used) {
            return back()->with('error', __('custom.This medication is used in prescriptions and cannot be deleted'));
        }

        $medication->delete();

        return back()->with('success', __('custom.Medication Deleted Successfully'));
    }
}

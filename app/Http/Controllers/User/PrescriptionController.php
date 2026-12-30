<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\PrescriptionRequest;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Services\WhatsApp\PrescriptionNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PrescriptionController extends Controller
{

   
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $tenantId = auth('web')->user()->tenant_id;

        $prescriptions = Prescription::query()
            ->where('tenant_id', $tenantId)
            ->with([
                'patient',
                'items.medication',
            ])
            ->withCount('items')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('prescription_name', 'like', "%{$search}%")
                        ->orWhereHas('patient', function ($patientQuery) use ($search) {
                            $patientQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('prescription_date')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view(
                'user.prescriptions.partials.table',
                compact('prescriptions')
            )->render();
        }

        return view(
            'user.prescriptions.index',
            compact('prescriptions')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
       $tenantId = auth('web')->user()->tenant_id;

        $patients = Patient::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        $medications = Medication::query()
            ->visibleTo($tenantId)
            ->orderBy('name')
            ->get();

        return view(
            'user.prescriptions.create',
            compact('patients', 'medications')
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    // public function store(PrescriptionRequest $request)
    // {
    //      $tenantId = auth('web')->user()->tenant_id;

    //     $validated = $request->validated();
       
    //     $patient = Patient::query()
    //         ->where('tenant_id', $tenantId)
    //         ->findOrFail($validated['patient_id']);

    //     /*
    //      * Make sure all medications belong to current tenant.
    //      */
    //     $medicationIds = collect($validated['items'])
    //         ->pluck('medication_id')
    //         ->unique();

    //     $validMedicationCount = Medication::query()
    //         ->where('tenant_id', $tenantId)
    //         ->whereIn('id', $medicationIds)
    //         ->count();

    //     if ($validMedicationCount !== $medicationIds->count()) {
    //         return back()
    //             ->withInput()
    //             ->withErrors([
    //                 'items' => __('custom.One or more selected medications are invalid.')
    //             ]);
    //     }

    //     $prescription = DB::transaction(function () use (
    //         $validated,
    //         $tenantId
    //     ) {
    //         $prescription = Prescription::create([
    //             'tenant_id' => $tenantId,
    //             'patient_id' => $validated['patient_id'],
    //             'prescription_name' => $validated['prescription_name'],
    //             'prescription_date' => $validated['prescription_date'],
    //             'status' => 'pending',
    //             'created_by' => auth('web')->id(),
    //         ]);

    //         foreach ($validated['items'] as $item) {

    //             $prescriptionItem = $prescription->items()->create([
    //                 'medication_id' => $item['medication_id'],
    //                 'dosage' => $item['dosage'],
    //                 'frequency' => $item['frequency'],
    //                 'duration_value' => $item['duration_value'] ?? null,
    //                 'duration_unit' => $item['duration_unit'] ?? null,
    //     //                 'is_chronic' => $item['is_chronic'] ?? false,
    //                 'refill_enabled' => $item['refill_enabled'] ?? false,
    //                 'refill_cycle_days' => $item['refill_cycle_days'] ?? null,
    //             ]);

    //             /*
    //              * Create Patient Treatment for chronic medication.
    //              */
    //             if ($prescriptionItem->is_chronic) {
    //                 $this->createPatientTreatment(
    //                     $prescription,
    //                     $prescriptionItem
    //                 );
    //             }
    //         }
    //          return $prescription;
    //     });

    //    $medicines = $prescription->items()
    // ->with('medication')
    // ->get()
    // ->toArray();
 
    // // dd($medicines);

    //     $response = $this->whatsappService->sendPrescription(
    //     // to: '201096946204',
    //     to: '01064206769',
    //     pharmacyName: 'صيدلية فايز',
    //     clientName: 'عمرو الحلفاوي',
    //     medicines: $medicines
    // );
        

    //     return redirect()
    //         ->route('prescriptions.index')
    //         ->with(
    //             'success',
    //             __('custom.Prescription created successfully.')
    //         );

    // }



public function store(PrescriptionRequest $request)
{
    $user     = auth('web')->user();
    $tenantId = $user->tenant_id;
    $tenant   = $user->tenant; // عدّل لو العلاقة اسمها مختلف: Tenant::findOrFail($tenantId)

    $validated = $request->validated();

    $patient = Patient::query()
        ->where('tenant_id', $tenantId)
        ->findOrFail($validated['patient_id']);

    /*
     * Make sure all medications belong to current tenant.
     */
    $medicationIds = collect($validated['items'])
        ->pluck('medication_id')
        ->unique();

    $validMedicationCount = Medication::query()
        ->visibleTo($tenantId)
        ->whereIn('id', $medicationIds)
        ->count();

    if ($validMedicationCount !== $medicationIds->count()) {
        return back()
            ->withInput()
            ->withErrors([
                'items' => __('custom.One or more selected medications are invalid.')
            ]);
    }

    $prescription = DB::transaction(function () use ($validated, $tenantId) {
        $prescription = Prescription::create([
            'tenant_id'         => $tenantId,
            'patient_id'        => $validated['patient_id'],
            'prescription_name' => $validated['prescription_name'],
            'prescription_date' => $validated['prescription_date'],
            'created_by'        => auth('web')->id(),
        ]);

        foreach ($validated['items'] as $item) {
            $prescriptionItem = $prescription->items()->create([
                'medication_id'       => $item['medication_id'],
                'dosage'              => $item['dosage'],
                'frequency'           => $item['frequency'],
                'duration_value'      => $item['duration_value'] ?? null,
                'duration_unit'       => $item['duration_unit'] ?? null,
                'is_chronic'          => $item['is_chronic'] ?? false,
                'refill_enabled'      => $item['refill_enabled'] ?? false,
                'refill_cycle_days'   => $item['refill_cycle_days'] ?? null,
            ]);

            /*
             * Create Patient Treatment for chronic medication.
             */
            $this->syncPatientTreatment($prescription, $prescriptionItem);
        }

        return $prescription;
    });

    /*
     * Queue the dosage message for the patient's WhatsApp (sent from the pharmacy's own linked number).
     * A WhatsApp problem never cancels the saved prescription, it only shows a warning.
     */
    $whatsappWarning = app(PrescriptionNotifier::class)->notify($prescription, $patient, $tenant);

    $redirect = redirect()
        ->route('prescriptions.index')
        ->with('success', __('custom.Prescription created successfully.'));

    if ($whatsappWarning) {
        $redirect->with('warning', $whatsappWarning);
    }

    return $redirect;
}


    /**
     * Display the specified resource.
     */
    public function show(Prescription $prescription)
    {
       if($prescription->tenant_id != auth("web")->user()->tenant_id)
        {
            return redirect()->back()->with("error" , __("custom.This item isn't exist"));
        }

        $prescription->load([
            'patient',
            'items.medication',
            'items.patientTreatment',
        ]);

        return view(
            'user.prescriptions.show',
            compact('prescription')
        );
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Prescription $prescription)
    {
        if($prescription->tenant_id != auth("web")->user()->tenant_id)
        {
            return redirect()->back()->with("error" , __("custom.This item isn't exist"));
        }

     $prescription->load([
            'patient',
            'items.medication',
            'items.patientTreatment',
        ]);

        $tenantId = auth('web')->user()->tenant_id;

        $patients = Patient::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        $medications = Medication::query()
            ->visibleTo($tenantId)
            ->orderBy('name')
            ->get();

        return view(
            'user.prescriptions.edit',
            compact(
                'prescription',
                'patients',
                'medications'
            )
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PrescriptionRequest $request, Prescription $prescription)
    {
         if($prescription->tenant_id != auth("web")->user()->tenant_id)
        {
            return redirect()->back()->with("error" , __("custom.This item isn't exist"));
        }

       /*
         * Do not modify historical prescriptions.
         */
        // if ($prescription->dispensations()->exists()) {
        //     return redirect()
        //         ->route('prescriptions.show', $prescription)
        //         ->with(
        //             'error',
        //             __('custom.This prescription cannot be edited because it has already been dispensed.')
        //         );
        // }

        $tenantId = auth('web')->user()->tenant_id;

        $validated = $request->validated();
       
        /*
         * Tenant validation for patient.
         */
        Patient::query()
            ->where('tenant_id', $tenantId)
            ->findOrFail($validated['patient_id']);

        /*
         * Tenant validation for medications.
         */
        $medicationIds = collect($validated['items'])
            ->pluck('medication_id')
            ->unique();

        $validMedicationCount = Medication::query()
            ->visibleTo($tenantId)
            ->whereIn('id', $medicationIds)
            ->count();

        if ($validMedicationCount !== $medicationIds->count()) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' => __('custom.One or more selected medications are invalid.')
                ]);
        }

        DB::transaction(function () use (
            $validated,
            $prescription
        ) {

            /*
             * Update prescription itself.
             */
            $prescription->update([
                'patient_id' => $validated['patient_id'],
                'prescription_name' => $validated['prescription_name'],
                'prescription_date' => $validated['prescription_date'],
            ]);

            /*
             * Existing item IDs belonging to this prescription.
             */
            $existingItems = $prescription->items()->get();

            $submittedItemIds = collect($validated['items'])
                ->pluck('id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            /*
             * Delete items removed from the edit form.
             */
            foreach ($existingItems as $existingItem) {

                if (!in_array(
                    $existingItem->id,
                    $submittedItemIds,
                    true
                )) {

                    /*
                     * Delete associated treatment first.
                     */
                    // PatientTreatment::where(
                    //     'prescription_item_id',
                    //     $existingItem->id
                    // )->delete();

                    PatientTreatment::where('prescription_item_id', $existingItem->id)->delete();

                    $existingItem->delete();
                }
            }

            /*
             * Update existing items or create new items.
             */
            foreach ($validated['items'] as $item) {

                $prescriptionItem = null;

                if (!empty($item['id'])) {

                    $prescriptionItem = $prescription->items()
                        ->where('id', $item['id'])
                        ->firstOrFail();

                    $prescriptionItem->update([
                        'medication_id' => $item['medication_id'],
                        'dosage' => $item['dosage'],
                        'frequency' => $item['frequency'],
                        'duration_value' =>
                            $item['duration_value'] ?? null,
                        'duration_unit' =>
                            $item['duration_unit'] ?? null,
                        'is_chronic' =>
                            $item['is_chronic'] ?? false,
                        'refill_enabled' =>
                            $item['refill_enabled'] ?? false,
                        'refill_cycle_days' =>
                            $item['refill_cycle_days'] ?? null
                    ]);

                } else {

                    /*
                     * New item added during editing.
                     */
                    $prescriptionItem = $prescription->items()->create([
                        'medication_id' => $item['medication_id'],
                        'dosage' => $item['dosage'],
                        'frequency' => $item['frequency'],
                        'duration_value' =>
                            $item['duration_value'] ?? null,
                        'duration_unit' =>
                            $item['duration_unit'] ?? null,
                        'is_chronic' =>
                            $item['is_chronic'] ?? false,
                        'refill_enabled' =>
                            $item['refill_enabled'] ?? false,
                        'refill_cycle_days' =>
                            $item['refill_cycle_days'] ?? null,
                    ]);
                }

                /*
                 * Keep the chronic-medication follow-up (and its WhatsApp reminders) in step with the item.
                 */
                $this->syncPatientTreatment($prescription->fresh(), $prescriptionItem->fresh());

            }
        });

        return redirect()
            ->route('prescriptions.show', $prescription)
            ->with(
                'success',
                __('custom.Prescription updated successfully.')
            );

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Prescription $prescription)
    {
        if($prescription->tenant_id != auth("web")->user()->tenant_id)
        {
            return redirect()->back()->with("error" , __("custom.This item isn't exist"));
        }

        // if ($prescription->dispensations()->exists()) {

        //     return response()->json([
        //         'message' => __(
        //             'custom.This prescription cannot be deleted because it has dispensing history.'
        //         ),
        //     ], 422);
        // }

        DB::transaction(function () use ($prescription) {

            PatientTreatment::whereIn('prescription_item_id', $prescription->items()->pluck('id'))->delete();

            /*
             * Remove patient treatments belonging to this prescription.
             */
            // PatientTreatment::whereHas(
            //     'prescriptionItems',
            //     function ($query) use ($prescription) {
            //         $query->where(
            //             'prescription_item_id',
            //             $prescription->id
            //         );
            //     }
            // )->delete();

            /*
             * Prescription items are deleted automatically
             * because of cascadeOnDelete().
             */
            $prescription->delete();
        });

        return response()->json([
            'message' => __('custom.Prescription deleted successfully.'),
        ]);

    }


    /**
     * Creates, updates or removes the follow-up record of a prescription item.
     * - not chronic: no follow-up (an existing one is removed, so no reminder is sent)
     * - chronic: cycle = chosen days, otherwise the treatment duration, otherwise 30 days;
     *   the first refill date counts from the prescription date. A treatment already renewed by the pharmacy
     *   keeps its own refill date, only the cycle/settings change.
     */
    private function syncPatientTreatment(Prescription $prescription, PrescriptionItem $item): void
    {
        if (! $item->is_chronic) {
            PatientTreatment::where('prescription_item_id', $item->id)->delete();

            return;
        }

        $cycleDays = $this->cycleDays($item);
        $treatment = PatientTreatment::firstOrNew(['prescription_item_id' => $item->id]);

        $attributes = [
            'tenant_id' => $prescription->tenant_id,
            'patient_id' => $prescription->patient_id,
            'medication_id' => $item->medication_id,
            'dosage' => $item->dosage,
            'frequency' => $item->frequency,
            'cycle_days' => $cycleDays,
            'refill_enabled' => (bool) $item->refill_enabled,
            'reminder_enabled' => true,
        ];

        if (! $treatment->exists || ! $treatment->last_dispensed_at) {
            $nextRefill = Carbon::parse($prescription->prescription_date)->startOfDay()->addDays($cycleDays)->toDateString();

            // A new refill date means a new reminder.
            if ($treatment->exists && $treatment->next_refill_date != $nextRefill) {
                $attributes['last_reminded_for'] = null;
            }

            $attributes['next_refill_date'] = $nextRefill;
        }

        $treatment->fill($attributes)->save();
    }

    private function cycleDays(PrescriptionItem $item): int
    {
        if ($item->refill_cycle_days) {
            return (int) $item->refill_cycle_days;
        }

        if ($item->duration_value) {
            $perUnit = match ($item->duration_unit) {
                'weeks' => 7,
                'months' => 30,
                default => 1,
            };

            return max(1, (int) $item->duration_value * $perUnit);
        }

        return 30;
    }
}

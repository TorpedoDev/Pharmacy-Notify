<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PatientTreatment;
use Illuminate\Http\Request;

class PatientTreatmentController extends Controller
{
    /**
     * The patient picked up a new supply: the next cycle starts today and its reminder will be sent again.
     */
    public function renew(PatientTreatment $treatment)
    {
        if ($treatment->tenant_id != auth('web')->user()->tenant_id) {
            return redirect()->back()->with('error', __("custom.This item isn't exist"));
        }

        $treatment->update([
            'last_dispensed_at' => now(),
            'next_refill_date' => today()->addDays((int) $treatment->cycle_days)->toDateString(),
            'last_reminded_for' => null,
        ]);

        return redirect()->back()->with('success', __('custom.Refill renewed, the next reminder is scheduled'));
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

<?php

namespace App\Services\WhatsApp;

use App\Jobs\SendPrescriptionWhatsApp;
use App\Models\Medication;
use App\Models\PatientTreatment;
use App\Models\Tenant;
use App\Models\WhatsAppMessage;
use App\Services\MessageQuota;
use App\Support\PhoneNumber;
use Illuminate\Support\Carbon;

/**
 * Chronic medication reminder. Every pharmacy chooses (Settings) whether reminders are sent and how many days
 * before the refill date. A treatment is reminded once per cycle (last_reminded_for = its next_refill_date);
 * when the patient renews, the next cycle starts and is reminded again.
 * A reminder missed because the scheduler or the pharmacy's WhatsApp was down is still sent for a few days after the date.
 */
class RefillReminderService
{
    public function __construct(private WhatsAppGateway $gateway)
    {
    }

    /** @return int number of messages queued */
    public function run(?Carbon $today = null): int
    {
        if (! config('whatsapp.enabled')) {
            return 0;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $grace = (int) config('whatsapp.refill_grace_days', 2);
        $queued = 0;

        $tenants = Tenant::query()
            ->where('refill_reminder_enabled', true)
            ->withActiveSubscription()
            ->get();

        foreach ($tenants as $tenant) {
            $queued += $this->runForTenant($tenant, $today, $grace);
        }

        return $queued;
    }

    private function runForTenant(Tenant $tenant, Carbon $today, int $grace): int
    {
        // No message balance: nothing is queued or marked, the reminder goes out once the balance is back (within the grace days).
        if (! app(MessageQuota::class)->canSend($tenant)) {
            return 0;
        }

        $daysBefore = max(1, (int) $tenant->refill_reminder_days_before);

        $treatments = PatientTreatment::query()
            ->where('tenant_id', $tenant->id)
            ->where('refill_enabled', true)
            ->where('reminder_enabled', true)
            ->whereDate('next_refill_date', '>=', $today->copy()->subDays($grace)->toDateString())
            ->whereDate('next_refill_date', '<=', $today->copy()->addDays($daysBefore)->toDateString())
            ->where(fn ($q) => $q->whereNull('last_reminded_for')->orWhereColumn('last_reminded_for', '!=', 'next_refill_date'))
            ->whereHas('patient', fn ($q) => $q->whereNotNull('whatsapp_number')->where('whatsapp_number', '!=', ''))
            ->whereHas('prescriptionItem') // a treatment whose prescription item was removed is never reminded
            ->with('patient')
            ->get();

        if ($treatments->isEmpty() || ! $this->isConnected($tenant->id)) {
            // Pharmacy not linked (or service down): nothing is marked, the next daily run tries again.
            return 0;
        }

        $medNames = Medication::whereIn('id', $treatments->pluck('medication_id'))->pluck('name', 'id');
        $queued = 0;

        foreach ($treatments->groupBy('patient_id') as $group) {
            $patient = $group->first()->patient;
            $phone = PhoneNumber::international($patient->whatsapp_number);

            if (! $phone) {
                continue;
            }

            $message = WhatsAppMessage::create([
                'tenant_id' => $tenant->id,
                'patient_id' => $patient->id,
                'type' => 'refill_reminder',
                'to_phone' => $phone,
                'body' => $this->body($patient->name, $tenant->name, $group, $medNames, $today),
                'status' => 'pending',
                'treatment_ids' => $group->pluck('id')->all(),
            ]);

            // Marked now so the same cycle is not queued twice; a failed send clears the mark (WhatsAppMessage::markFailed).
            PatientTreatment::whereIn('id', $group->pluck('id'))->each(
                fn (PatientTreatment $t) => $t->update(['last_reminded_for' => $t->next_refill_date])
            );

            SendPrescriptionWhatsApp::dispatch($message);
            $queued++;
        }

        return $queued;
    }

    private function isConnected(int $tenantId): bool
    {
        try {
            return ($this->gateway->status($tenantId, 3)['status'] ?? '') === 'connected';
        } catch (GatewayException) {
            return false;
        }
    }

    private function body(string $patient, string $pharmacy, $group, $medNames, Carbon $today): string
    {
        $locale = config('whatsapp.message_locale', 'ar');
        $t = fn (string $key, array $r = []) => __("whatsapp.$key", $r, $locale);

        $lines = [$t('greeting', ['name' => $patient]), $t('from', ['pharmacy' => $pharmacy]), '', $t('refill_intro'), ''];

        foreach ($group as $i => $treatment) {
            $due = Carbon::parse($treatment->next_refill_date)->startOfDay();
            $days = (int) $today->diffInDays($due, false);
            $when = $days > 0 ? $t('refill_in_days', ['days' => $days]) : ($days === 0 ? $t('refill_today') : $t('refill_overdue', ['days' => abs($days)]));
            $lines[] = ($i + 1) . ') ' . trim($medNames[$treatment->medication_id] ?? '') . ' — ' . $when;
        }

        $lines[] = '';
        $lines[] = $t('refill_closing');

        return implode("\n", $lines);
    }
}

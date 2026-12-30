<?php

namespace App\Services\WhatsApp;

use App\Jobs\SendPrescriptionWhatsApp;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Tenant;
use App\Models\WhatsAppMessage;
use App\Support\PhoneNumber;

/**
 * Called after a prescription is saved. Never throws: a WhatsApp problem must not undo the prescription.
 */
class PrescriptionNotifier
{
    public function __construct(private WhatsAppGateway $gateway)
    {
    }

    /**
     * Queues the message. Returns a translated warning for the pharmacy when nothing will be sent, otherwise null.
     */
    public function notify(Prescription $prescription, Patient $patient, Tenant $tenant): ?string
    {
        if (! config('whatsapp.enabled')) {
            return null;
        }

        // Only patients with a WhatsApp number get a message; the normal phone is never used.
        if (blank($patient->whatsapp_number)) {
            return null;
        }

        $phone = PhoneNumber::international($patient->whatsapp_number);

        if (! $phone) {
            return __('custom.The patient WhatsApp number is not valid, the message was not sent');
        }

        try {
            $body = PrescriptionMessage::build($prescription);
        } catch (\Throwable $e) {
            report($e);

            return __('custom.The prescription was saved but the WhatsApp message could not be prepared');
        }

        $message = WhatsAppMessage::create([
            'tenant_id' => $tenant->id,
            'prescription_id' => $prescription->id,
            'patient_id' => $patient->id,
            'to_phone' => $phone,
            'body' => $body,
            'status' => 'pending',
        ]);

        // Pharmacy never linked (or unlinked) its WhatsApp: no point queueing. If the service itself is down we still queue, the job retries.
        try {
            $status = $this->gateway->status($tenant->id, 3)['status'] ?? 'disconnected';

            if ($status !== 'connected') {
                $message->markFailed('not_connected', 'This pharmacy is not connected to WhatsApp');

                return __('custom.Your pharmacy is not linked to WhatsApp, the message was not sent. Link it from the WhatsApp page, then resend');
            }
        } catch (GatewayException $e) {
            // service unreachable: let the queue retry
        }

        SendPrescriptionWhatsApp::dispatch($message)->afterCommit();

        return null;
    }
}

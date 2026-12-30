<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'tenant_id', 'prescription_id', 'patient_id', 'type', 'to_phone', 'body', 'status',
        'attempts', 'error_code', 'error_message', 'provider_message_id', 'sent_at', 'treatment_ids', 'charged_from', 'charged_credit_id', 'charged_at',
    ];

    protected $casts = ['sent_at' => 'datetime', 'treatment_ids' => 'array', 'charged_at' => 'datetime'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function markSent(?string $providerId): void
    {
        $this->update([
            'status' => 'sent',
            'provider_message_id' => $providerId,
            'sent_at' => now(),
            'error_code' => null,
            'error_message' => null,
        ]);
    }

    public function markFailed(string $code, ?string $message = null): void
    {
        $this->update(['status' => 'failed', 'error_code' => $code, 'error_message' => $message]);

        // A message that was not delivered does not cost the pharmacy anything.
        app(\App\Services\MessageQuota::class)->refund($this);

        // A reminder that never reached the patient must be tried again by the next daily run.
        if ($this->type === 'refill_reminder' && ! empty($this->treatment_ids)) {
            PatientTreatment::whereIn('id', $this->treatment_ids)->update(['last_reminded_for' => null]);
        }
    }
}

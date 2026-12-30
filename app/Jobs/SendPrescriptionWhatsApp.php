<?php

namespace App\Jobs;

use App\Models\WhatsAppMessage;
use App\Services\MessageQuota;
use App\Services\WhatsApp\GatewayException;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Sends one prescription message. Temporary problems (service down, WhatsApp hiccup) are retried,
 * permanent ones (pharmacy not linked, number not on WhatsApp) fail at once and show in the pharmacy's message list.
 */
class SendPrescriptionWhatsApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public function __construct(public WhatsAppMessage $message)
    {
    }

    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(WhatsAppGateway $gateway): void
    {
        $message = $this->message->fresh();

        if (! $message || $message->status === 'sent') {
            return;
        }

        // Charged once; a retry of the same message does not cost again, a failed message is given back.
        if (! app(MessageQuota::class)->charge($message)) {
            $message->markFailed('no_credits', __('custom.Not enough message credit, buy a message pack to continue'));

            return;
        }

        $message->increment('attempts');

        try {
            $result = $gateway->send($message->tenant_id, $message->to_phone, $message->body);
        } catch (GatewayException $e) {
            if ($e->isTemporary() && $this->attempts() < $this->tries) {
                $message->update(['error_code' => $e->errorCode, 'error_message' => $e->getMessage()]);
                $this->release($this->backoff()[min($this->attempts() - 1, 2)]);

                return;
            }

            $message->markFailed($e->errorCode, $e->getMessage());

            return;
        }

        $message->markSent($result['id'] ?? null);
    }

    public function failed(Throwable $e): void
    {
        $this->message->markFailed('server_error', $e->getMessage());
    }
}

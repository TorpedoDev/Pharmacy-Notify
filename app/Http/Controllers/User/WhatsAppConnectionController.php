<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Jobs\SendPrescriptionWhatsApp;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\GatewayException;
use App\Services\WhatsApp\WhatsAppGateway;

/**
 * Where the pharmacy links its own WhatsApp number (scan a QR like WhatsApp Web) and sees the messages sent.
 */
class WhatsAppConnectionController extends Controller
{
    public function __construct(private WhatsAppGateway $gateway)
    {
    }

    public function index()
    {
        $tenantId = auth('web')->user()->tenant_id;

        $session = $this->safeStatus($tenantId);

        $messages = WhatsAppMessage::where('tenant_id', $tenantId)
            ->with('patient')
            ->latest()
            ->limit(20)
            ->get();

        return view('user.whatsapp.index', compact('session', 'messages'));
    }

    /** Polled by the page every few seconds while the QR is on screen. */
    public function status()
    {
        return response()->json($this->safeStatus(auth('web')->user()->tenant_id));
    }

    public function start()
    {
        try {
            $this->gateway->start(auth('web')->user()->tenant_id);
        } catch (GatewayException $e) {
            return redirect()->route('whatsapp-session.index')->with('error', $this->errorText($e));
        }

        return redirect()->route('whatsapp-session.index');
    }

    public function disconnect()
    {
        try {
            $this->gateway->disconnect(auth('web')->user()->tenant_id);
        } catch (GatewayException $e) {
            return redirect()->route('whatsapp-session.index')->with('error', $this->errorText($e));
        }

        return redirect()->route('whatsapp-session.index')->with('success', __('custom.WhatsApp disconnected'));
    }

    public function resend(WhatsAppMessage $message)
    {
        if ($message->tenant_id !== auth('web')->user()->tenant_id) {
            abort(404);
        }

        if ($message->status !== 'failed') {
            return back();
        }

        $message->update(['status' => 'pending', 'error_code' => null, 'error_message' => null]);
        SendPrescriptionWhatsApp::dispatch($message);

        return back()->with('success', __('custom.The message was queued again'));
    }

    private function safeStatus(int $tenantId): array
    {
        try {
            return $this->gateway->status($tenantId);
        } catch (GatewayException $e) {
            return ['status' => 'unavailable', 'qr' => null, 'qr_image' => null, 'phone' => null];
        }
    }

    private function errorText(GatewayException $e): string
    {
        return $e->errorCode === 'service_unavailable'
            ? __('custom.The WhatsApp service is not running right now, try again in a moment')
            : __('custom.Could not complete the WhatsApp request') . ' (' . $e->errorCode . ')';
    }
}

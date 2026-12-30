<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/**
 * code: service_unavailable | unauthorized | not_connected | invalid_number | send_failed | start_failed | invalid_payload | server_error
 */
class GatewayException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $errorCode);
    }

    /** Worth trying again later (the service is down or WhatsApp had a hiccup). */
    public function isTemporary(): bool
    {
        return in_array($this->errorCode, ['service_unavailable', 'send_failed', 'start_failed', 'server_error'], true);
    }
}

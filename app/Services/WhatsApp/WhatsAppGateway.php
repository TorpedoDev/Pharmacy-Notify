<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Client of the Node WhatsApp service. One WhatsApp session per pharmacy: the session id is the tenant id.
 */
class WhatsAppGateway
{
    /** @return array{status:string, qr:?string, qr_image:?string, phone:?string} */
    public function status(int $tenantId, int $timeout = 5): array
    {
        return $this->call('get', "/sessions/{$tenantId}", timeout: $timeout);
    }

    public function start(int $tenantId): array
    {
        return $this->call('post', "/sessions/{$tenantId}/start", timeout: 20);
    }

    public function disconnect(int $tenantId): array
    {
        return $this->call('delete', "/sessions/{$tenantId}", timeout: 20);
    }

    /** @return array{id:?string} */
    public function send(int $tenantId, string $to, string $text): array
    {
        return $this->call('post', "/sessions/{$tenantId}/messages", ['to' => $to, 'text' => $text]);
    }

    private function call(string $method, string $path, array $data = [], ?int $timeout = null): array
    {
        try {
            $response = $this->http($timeout)->{$method}($path, $data ?: null);
        } catch (ConnectionException $e) {
            throw new GatewayException('service_unavailable', 'The WhatsApp service is not reachable');
        }

        if ($response->status() === 401) {
            throw new GatewayException('unauthorized', 'The WhatsApp service rejected the API key');
        }

        if ($response->failed()) {
            throw new GatewayException(
                (string) ($response->json('error') ?? 'server_error'),
                (string) ($response->json('message') ?? "HTTP {$response->status()}")
            );
        }

        return $response->json() ?? [];
    }

    private function http(?int $timeout): PendingRequest
    {
        return Http::baseUrl(config('whatsapp.url'))
            ->withHeaders(['X-Api-Key' => (string) config('whatsapp.key')])
            ->acceptJson()
            ->asJson()
            ->timeout($timeout ?? config('whatsapp.timeout'));
    }
}

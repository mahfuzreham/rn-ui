<?php

declare(strict_types=1);

namespace App\Services\WHMCS;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class WHMCSClient
{
    private function request(): PendingRequest
    {
        $identifier = config('whmcs.identifier');
        $secret = config('whmcs.secret');
        $endpoint = config('whmcs.api_url');

        if (!is_string($identifier) || $identifier === '' ||
            !is_string($secret) || $secret === '' ||
            !is_string($endpoint) || !str_starts_with($endpoint, 'https://')) {
            throw new RuntimeException('WHMCS API is not securely configured.');
        }

        return Http::asForm()
            ->acceptJson()
            ->connectTimeout(8)
            ->timeout((int) config('whmcs.timeout', 20))
            ->withOptions(['verify' => (bool) config('whmcs.verify_ssl', true), 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]]);
    }

    /**
     * Execute a WHMCS API action.
     *
     * Do not pass client identifiers from untrusted browser input. Callers must
     * resolve the WHMCS client ID from the authenticated server-side identity.
     */
    public function call(string $action, array $parameters = []): array
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $action)) {
            throw new RuntimeException('Invalid WHMCS API action.');
        }

        $payload = [
            'identifier' => config('whmcs.identifier'),
            'secret' => config('whmcs.secret'),
            'action' => $action,
            'responsetype' => 'json',
        ];

        // Prevent callers from overriding authentication fields or action.
        unset($parameters['identifier'], $parameters['secret'], $parameters['action'], $parameters['responsetype']);

        $response = $this->request()->post(
            config('whmcs.api_url'),
            array_merge($payload, $parameters)
        );

        $response->throw();
        $data = $response->json();

        if (!is_array($data) || ($data['result'] ?? null) !== 'success') {
            $message = is_array($data) ? ($data['message'] ?? 'Unknown WHMCS API error') : 'Invalid WHMCS response';
            throw new RuntimeException('WHMCS API request failed: '.mb_substr((string) $message, 0, 300));
        }

        return $data;
    }

    public function healthCheck(): array
    {
        return $this->call('GetCurrencies');
    }
}

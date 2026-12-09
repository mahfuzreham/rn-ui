<?php

declare(strict_types=1);

namespace App\Modules\Domains;

use App\Contracts\DomainRegistrarDriver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class SpaceshipRegistrarDriver implements DomainRegistrarDriver
{
    public function __construct(private readonly string $apiKey, private readonly string $apiSecret, private readonly string $baseUrl = 'https://spaceship.dev')
    {
        if ($apiKey === '' || $apiSecret === '' || (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https')) {
            throw new RuntimeException('Spaceship API key, secret and HTTPS endpoint are required.');
        }
    }

    private function request(string $method, string $path, array $payload = []): array
    {
        $client = Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->withHeaders(['X-API-Key' => $this->apiKey, 'X-API-Secret' => $this->apiSecret, 'Accept' => 'application/json'])
            ->timeout(30)->connectTimeout(8);
        $response = match (strtoupper($method)) {
            'GET' => $client->get($path, $payload),
            'POST' => $client->post($path, $payload),
            default => throw new RuntimeException('Unsupported Spaceship HTTP method.'),
        };
        if (!$response->successful() && $response->status() !== 202) {
            throw new RuntimeException('Spaceship API error ' . $response->status() . ': ' . (string) data_get($response->json(), 'detail', 'Request failed'));
        }
        return ['success' => true, 'http_status' => $response->status(), 'operation_id' => $response->header('spaceship-async-operationid'), 'data' => $response->json() ?? []];
    }

    public function testConnection(): array
    {
        return $this->request('GET', '/api/v1/domains', ['take' => 1, 'skip' => 0]);
    }

    public function checkOperation(string $operationId): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{6,190}$/', $operationId)) throw new RuntimeException('Invalid Spaceship async operation ID.');
        return $this->request('GET', '/api/v1/async-operations/' . rawurlencode($operationId));
    }

    public function checkAvailability(string $domain, array $options = []): array
    {
        $this->validateDomain($domain);
        return $this->request('POST', '/api/v1/domains/available', ['domains' => [$domain]]);
    }

    public function registerDomain(array $order): array
    {
        $domain = (string) ($order['domain'] ?? '');
        $this->validateDomain($domain);
        $contacts = $order['contacts'] ?? [];
        foreach (['registrant', 'admin', 'tech', 'billing'] as $key) {
            if (empty($contacts[$key])) throw new RuntimeException('Spaceship contact ID is required for ' . $key . '.');
        }
        return $this->request('POST', '/api/v1/domains/' . rawurlencode($domain), [
            'autoRenew' => (bool) ($order['auto_renew'] ?? false),
            'years' => max(1, min(10, (int) ($order['years'] ?? 1))),
            'privacyProtection' => $order['privacy_protection'] ?? ['level' => 'high', 'userConsent' => true],
            'contacts' => $contacts,
        ]);
    }

    public function transferDomain(array $order): array
    {
        throw new RuntimeException('Spaceship transfer requires its transfer-specific EPP and contact workflow. It is not enabled in this driver yet.');
    }

    public function renewDomain(string $remoteId, int $years = 1): array
    {
        $this->validateDomain($remoteId);
        $expiration = (string) ($this->request('GET', '/api/v1/domains/' . rawurlencode($remoteId))['data']['expirationDate'] ?? '');
        if ($expiration === '') throw new RuntimeException('Could not read current expiration date for renewal.');
        return $this->request('POST', '/api/v1/domains/' . rawurlencode($remoteId) . '/renew', [
            'years' => max(1, min(10, $years)), 'currentExpirationDate' => $expiration,
        ]);
    }

    public function updateNameservers(string $remoteId, array $nameservers): array
    {
        throw new RuntimeException('Nameserver update endpoint and payload must be enabled after provider-specific acceptance testing.');
    }

    private function validateDomain(string $domain): void
    {
        if (strlen($domain) > 253 || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new RuntimeException('A valid fully qualified domain name is required.');
        }
    }
}

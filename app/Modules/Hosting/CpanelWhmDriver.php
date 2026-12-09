<?php

declare(strict_types=1);

namespace App\Modules\Hosting;

use App\Contracts\HostingPanelDriver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class CpanelWhmDriver implements HostingPanelDriver
{
    public function __construct(private readonly string $baseUrl, private readonly string $username, private readonly string $apiToken)
    {
        $parts = parse_url($this->baseUrl);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new RuntimeException('WHM endpoint must be a valid HTTPS URL.');
        }
    }

    private function call(string $function, array $params): array
    {
        $url = rtrim($this->baseUrl, '/') . '/json-api/' . $function;
        $response = Http::withHeaders([
            'Authorization' => 'whm ' . $this->username . ':' . $this->apiToken,
            'Accept' => 'application/json',
        ])->timeout(25)->connectTimeout(8)->get($url, ['api.version' => 1] + $params);
        if (!$response->successful()) throw new RuntimeException('WHM API HTTP error: ' . $response->status());
        $json = $response->json();
        if (!is_array($json) || (int) data_get($json, 'metadata.result', 0) !== 1) {
            throw new RuntimeException((string) data_get($json, 'metadata.reason', 'WHM API operation failed.'));
        }
        return $json;
    }

    public function testConnection(): array
    {
        return $this->call('listaccts', ['searchtype' => 'user', 'search' => $this->username]);
    }

    public function createAccount(array $service, array $credentials = []): array
    {
        $username = (string) ($service['username'] ?? '');
        $domain = strtolower((string) ($service['domain'] ?? ''));
        $package = (string) ($service['package'] ?? '');
        $password = (string) ($credentials['password'] ?? '');
        if (!preg_match('/^[a-z][a-z0-9]{0,15}$/', $username) || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || $password === '' || $package === '') {
            throw new RuntimeException('Valid username, domain, package and generated account password are required.');
        }
        $result = $this->call('createacct', [
            'username' => $username, 'domain' => $domain, 'password' => $password,
            'plan' => $package, 'contactemail' => (string) ($service['email'] ?? ''),
        ]);
        return ['success' => true, 'remote_id' => $username, 'domain' => $domain, 'response' => $result];
    }

    public function suspendAccount(string $remoteId, string $reason = ''): array
    {
        return $this->call('suspendacct', ['user' => $this->usernameFor($remoteId), 'reason' => $reason ?: 'Service suspended by ResellNom']);
    }

    public function unsuspendAccount(string $remoteId): array
    {
        return $this->call('unsuspendacct', ['user' => $this->usernameFor($remoteId)]);
    }

    public function terminateAccount(string $remoteId): array
    {
        return $this->call('removeacct', ['user' => $this->usernameFor($remoteId), 'keepdns' => 0]);
    }

    public function changePackage(string $remoteId, string $package): array
    {
        if ($package === '') throw new RuntimeException('Package is required.');
        return $this->call('changepackage', ['user' => $this->usernameFor($remoteId), 'pkg' => $package]);
    }

    public function getAccountStatus(string $remoteId): array
    {
        $result = $this->call('accountsummary', ['user' => $this->usernameFor($remoteId)]);
        return ['success' => true, 'data' => data_get($result, 'data.acct.0', []), 'response' => $result];
    }

    private function usernameFor(string $remoteId): string
    {
        if (!preg_match('/^[a-z][a-z0-9]{0,15}$/', $remoteId)) throw new RuntimeException('Invalid cPanel username identifier.');
        return $remoteId;
    }
}

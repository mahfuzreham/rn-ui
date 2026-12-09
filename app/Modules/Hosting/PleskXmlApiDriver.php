<?php

declare(strict_types=1);

namespace App\Modules\Hosting;

use App\Contracts\HostingPanelDriver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PleskXmlApiDriver implements HostingPanelDriver
{
    public function __construct(private readonly string $baseUrl, private readonly string $username, private readonly string $password)
    {
        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https' || !parse_url($baseUrl, PHP_URL_HOST) || $username === '' || $password === '') {
            throw new RuntimeException('Plesk requires an HTTPS endpoint and administrator/API credentials.');
        }
    }

    private function xml(string $body): array
    {
        $response = Http::withHeaders([
            'HTTP_AUTH_LOGIN' => $this->username,
            'HTTP_AUTH_PASSWD' => $this->password,
            'Content-Type' => 'text/xml',
            'Accept' => 'text/xml',
        ])->timeout(30)->connectTimeout(8)->withBody($body, 'text/xml')
            ->post(rtrim($this->baseUrl, '/') . '/enterprise/control/agent.php');
        if (!$response->successful()) throw new RuntimeException('Plesk XML API HTTP error: ' . $response->status());
        $parsed = @simplexml_load_string($response->body());
        if ($parsed === false) throw new RuntimeException('Plesk returned an invalid XML response.');
        $status = (string) ($parsed->webspace->add->result->status ?? $parsed->webspace->set->result->status ?? $parsed->webspace->del->result->status ?? $parsed->webspace->get->result->status ?? $parsed->webspace->{'switch-subscription'}->result->status ?? '');
        if ($status !== '' && $status !== 'ok') {
            $message = (string) ($parsed->webspace->add->result->errtext ?? $parsed->webspace->set->result->errtext ?? $parsed->webspace->del->result->errtext ?? 'Plesk operation failed.');
            throw new RuntimeException($message);
        }
        return json_decode(json_encode($parsed, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testConnection(): array
    {
        return $this->xml('<packet version="1.6.9.1"><webspace><get><filter><name>__resellnom_connection_test__.invalid</name></filter><dataset><gen_info/></dataset></get></webspace></packet>');
    }

    public function testConnection(): array
    {
        $response = Http::withBasicAuth($this->username, $this->password)->acceptJson()->timeout(20)->connectTimeout(8)
            ->get(rtrim($this->baseUrl, '/') . '/api/v2/domains');
        if (!$response->successful()) throw new RuntimeException('Plesk REST API connection failed: ' . $response->status());
        return ['success' => true, 'domains_visible' => is_array($response->json())];
    }

    public function createAccount(array $service, array $credentials = []): array
    {
        $domain = $this->domain((string) ($service['domain'] ?? ''));
        $login = (string) ($service['username'] ?? '');
        $password = (string) ($credentials['password'] ?? '');
        $ip = (string) ($service['ip_address'] ?? '');
        $plan = (string) ($service['package'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $login) || $password === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new RuntimeException('Plesk subscription requires a valid login, password and server IP address.');
        }
        $e = fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $planXml = $plan !== '' ? '<plan-name>' . $e($plan) . '</plan-name>' : '';
        $body = '<packet version="1.6.9.1"><webspace><add><gen_setup><name>' . $e($domain) . '</name><ip_address>' . $e($ip) . '</ip_address></gen_setup><hosting><vrt_hst><property><name>ftp_login</name><value>' . $e($login) . '</value></property><property><name>ftp_password</name><value>' . $e($password) . '</value></property><ip_address>' . $e($ip) . '</ip_address></vrt_hst></hosting>' . $planXml . '</add></webspace></packet>';
        return ['success' => true, 'remote_id' => $domain, 'response' => $this->xml($body)];
    }

    public function suspendAccount(string $remoteId, string $reason = ''): array
    {
        $domain = $this->domain($remoteId);
        $e = htmlspecialchars($domain, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return $this->xml('<packet version="1.6.9.1"><webspace><set><filter><name>' . $e . '</name></filter><values><status>16</status></values></set></webspace></packet>');
    }

    public function unsuspendAccount(string $remoteId): array
    {
        $domain = $this->domain($remoteId);
        $e = htmlspecialchars($domain, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return $this->xml('<packet version="1.6.9.1"><webspace><set><filter><name>' . $e . '</name></filter><values><status>0</status></values></set></webspace></packet>');
    }

    public function terminateAccount(string $remoteId): array
    {
        $domain = $this->domain($remoteId);
        $e = htmlspecialchars($domain, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return $this->xml('<packet version="1.6.9.1"><webspace><del><filter><name>' . $e . '</name></filter></del></webspace></packet>');
    }

    public function changePackage(string $remoteId, string $package): array
    {
        $domain = $this->domain($remoteId);
        $e = fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return $this->xml('<packet version="1.6.9.1"><webspace><switch-subscription><filter><name>' . $e($domain) . '</name></filter><plan-name>' . $e($package) . '</plan-name></switch-subscription></webspace></packet>');
    }

    public function getAccountStatus(string $remoteId): array
    {
        $domain = $this->domain($remoteId);
        $e = htmlspecialchars($domain, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return $this->xml('<packet version="1.6.9.1"><webspace><get><filter><name>' . $e . '</name></filter><dataset><gen_info/></dataset></get></webspace></packet>');
    }

    private function domain(string $domain): string
    {
        if (!filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) throw new RuntimeException('Valid domain name is required.');
        return strtolower($domain);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use App\Contracts\PaymentGatewayDriver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class ShurjoPayV2Driver implements PaymentGatewayDriver
{
    public function __construct(
        private readonly string $username,
        private readonly string $password,
        private readonly string $prefix,
        private readonly bool $sandbox = true,
    ) {
        if ($username === '' || $password === '' || $prefix === '') throw new RuntimeException('shurjoPay username, password and merchant prefix are required.');
    }

    private function baseUrl(): string
    {
        return $this->sandbox ? 'https://sandbox.shurjopayment.com/api' : 'https://engine.shurjopayment.com/api';
    }

    private function auth(): array
    {
        $key = 'resellnom.shurjopay.token.' . hash('sha256', $this->username . ($this->sandbox ? 'sandbox' : 'live'));
        return Cache::remember($key, now()->addMinutes(14), function (): array {
            $response = Http::acceptJson()->timeout(30)->connectTimeout(8)->post($this->baseUrl() . '/get_token', [
                'username' => $this->username, 'password' => $this->password,
            ]);
            $data = $response->json();
            if (!$response->successful() || empty($data['token']) || empty($data['store_id'])) {
                throw new RuntimeException('shurjoPay authentication failed: ' . (string) ($data['message'] ?? $response->status()));
            }
            return ['token' => (string) $data['token'], 'token_type' => (string) ($data['token_type'] ?? 'Bearer'), 'store_id' => (string) $data['store_id']];
        });
    }

    public function testConnection(): bool
    {
        return !empty($this->auth()['token']);
    }

    private function api(string $path, array $payload): array
    {
        $auth = $this->auth();
        $response = Http::acceptJson()->withToken($auth['token'])->timeout(30)->connectTimeout(8)
            ->post($this->baseUrl() . $path, $payload);
        if (!$response->successful()) throw new RuntimeException('shurjoPay API HTTP error: ' . $response->status());
        $data = $response->json();
        if (!is_array($data)) throw new RuntimeException('shurjoPay returned an invalid response.');
        return $data;
    }

    public function createCheckout(array $invoice, array $customer, array $options = []): array
    {
        $returnUrl = (string) ($options['return_url'] ?? '');
        $cancelUrl = (string) ($options['cancel_url'] ?? $returnUrl);
        if (!str_starts_with($returnUrl, 'https://') || !str_starts_with($cancelUrl, 'https://')) {
            throw new RuntimeException('shurjoPay return and cancel URLs must use HTTPS.');
        }
        $amount = number_format((float) ($invoice['balance'] ?? $invoice['total'] ?? 0), 2, '.', '');
        $currency = strtoupper((string) ($invoice['currency_code'] ?? 'BDT'));
        if ((float) $amount <= 0 || $currency !== 'BDT') throw new RuntimeException('shurjoPay checkout requires a positive BDT invoice.');
        $auth = $this->auth();
        $response = $this->api('/secret-pay', [
            'prefix' => $this->prefix, 'token' => $auth['token'], 'return_url' => $returnUrl, 'cancel_url' => $cancelUrl,
            'store_id' => $auth['store_id'], 'amount' => $amount, 'order_id' => (string) ($invoice['invoice_number'] ?? $invoice['id']),
            'currency' => $currency, 'customer_name' => trim((string) (($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''))) ?: 'ResellNom Customer',
            'customer_address' => (string) ($customer['address1'] ?? 'Bangladesh'), 'customer_email' => (string) ($customer['email'] ?? ''),
            'customer_phone' => (string) ($customer['phone'] ?? '0000000000'), 'customer_city' => (string) ($customer['city'] ?? 'Dhaka'),
            'customer_post_code' => (string) ($customer['postcode'] ?? '1000'), 'client_ip' => (string) ($options['client_ip'] ?? '127.0.0.1'),
            'customer_country' => 'BD', 'value1' => (string) ($invoice['invoice_number'] ?? ''),
        ]);
        if (empty($response['checkout_url']) || empty($response['sp_order_id'])) throw new RuntimeException('shurjoPay did not return checkout_url and sp_order_id.');
        return ['checkout_url' => (string) $response['checkout_url'], 'reference' => (string) $response['sp_order_id'], 'session_id' => (string) $response['sp_order_id']];
    }

    public function verifyWebhook(array $payload, array $headers): array
    {
        $reference = (string) ($payload['order_id'] ?? $payload['sp_order_id'] ?? '');
        if ($reference === '') throw new RuntimeException('Missing shurjoPay order_id callback.');
        return $this->fetchTransaction($reference);
    }

    public function fetchTransaction(string $reference): array
    {
        $data = $this->api('/verification', ['order_id' => $reference]);
        $row = isset($data[0]) && is_array($data[0]) ? $data[0] : $data;
        $status = (string) ($row['transaction_status'] ?? $row['transactionStatus'] ?? '');
        $code = (string) ($row['sp_code'] ?? '');
        return [
            'success' => $code === '1000' && strtolower($status) === 'success',
            'reference' => $reference,
            'transaction_id' => (string) ($row['bank_trx_id'] ?? $row['id'] ?? ''),
            'amount' => number_format((float) ($row['amount'] ?? 0), 2, '.', ''),
            'currency' => (string) ($row['currency'] ?? 'BDT'),
            'status' => $status,
            'raw' => $row,
        ];
    }

    public function refund(string $reference, string $amount, string $currency, array $options = []): array
    {
        throw new RuntimeException('shurjoPay refund API is not included in this driver. Process refunds from the merchant portal until a verified refund workflow is added.');
    }
}

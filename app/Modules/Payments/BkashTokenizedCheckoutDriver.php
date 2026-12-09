<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use App\Contracts\PaymentGatewayDriver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class BkashTokenizedCheckoutDriver implements PaymentGatewayDriver
{
    public function __construct(
        private readonly string $appKey,
        private readonly string $appSecret,
        private readonly string $username,
        private readonly string $password,
        private readonly bool $sandbox = true,
    ) {
        foreach ([$appKey, $appSecret, $username, $password] as $value) {
            if ($value === '') throw new RuntimeException('All bKash merchant credentials are required.');
        }
    }

    private function baseUrl(): string
    {
        return $this->sandbox
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    }

    private function token(): string
    {
        $cacheKey = 'resellnom.bkash.token.' . hash('sha256', $this->appKey . ($this->sandbox ? 'sandbox' : 'live'));
        return Cache::remember($cacheKey, now()->addMinutes(50), function (): string {
            $response = Http::timeout(30)->connectTimeout(8)
                ->withHeaders(['username' => $this->username, 'password' => $this->password, 'Accept' => 'application/json'])
                ->post($this->baseUrl() . '/tokenized/checkout/token/grant', [
                    'app_key' => $this->appKey, 'app_secret' => $this->appSecret,
                ]);
            if (!$response->successful() || !$response->json('id_token')) {
                throw new RuntimeException('bKash token grant failed: ' . (string) $response->json('statusMessage', 'Authentication failed.'));
            }
            return (string) $response->json('id_token');
        });
    }

    public function testConnection(): bool
    {
        return $this->token() !== '';
    }

    private function api(string $path, array $payload): array
    {
        $response = Http::timeout(30)->connectTimeout(8)->withHeaders([
            'Authorization' => $this->token(),
            'X-App-Key' => $this->appKey,
            'Accept' => 'application/json',
        ])->post($this->baseUrl() . $path, $payload);
        if (!$response->successful()) throw new RuntimeException('bKash API HTTP error: ' . $response->status());
        $data = $response->json();
        if (!is_array($data)) throw new RuntimeException('bKash returned an invalid response.');
        if (($data['statusCode'] ?? '0000') !== '0000') {
            throw new RuntimeException((string) ($data['statusMessage'] ?? 'bKash transaction failed.'));
        }
        return $data;
    }

    public function createCheckout(array $invoice, array $customer, array $options = []): array
    {
        $callback = (string) ($options['callback_url'] ?? '');
        if (!str_starts_with($callback, 'https://')) throw new RuntimeException('A public HTTPS callback URL is required.');
        $amount = number_format((float) ($invoice['balance'] ?? $invoice['total'] ?? 0), 2, '.', '');
        if ((float) $amount <= 0 || strtoupper((string) ($invoice['currency_code'] ?? 'BDT')) !== 'BDT') {
            throw new RuntimeException('bKash checkout requires a positive BDT invoice.');
        }
        $data = $this->api('/tokenized/checkout/create', [
            'mode' => '0011',
            'payerReference' => (string) ($customer['email'] ?? 'ResellNom Customer'),
            'callbackURL' => $callback,
            'amount' => $amount,
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => (string) ($invoice['invoice_number'] ?? $invoice['id'] ?? ''),
        ]);
        if (empty($data['paymentID']) || empty($data['bkashURL'])) throw new RuntimeException('bKash did not return a checkout URL and payment ID.');
        return ['checkout_url' => (string) $data['bkashURL'], 'reference' => (string) $data['paymentID'], 'session_id' => (string) $data['paymentID']];
    }

    public function verifyWebhook(array $payload, array $headers): array
    {
        $paymentId = (string) ($payload['paymentID'] ?? '');
        if ($paymentId === '') throw new RuntimeException('Missing bKash paymentID in callback.');
        try {
            $executed = $this->api('/tokenized/checkout/execute', ['paymentID' => $paymentId]);
        } catch (\\Throwable $exception) {
            $executed = [];
        }
        if (($executed['transactionStatus'] ?? '') !== 'Completed') {
            $status = $this->fetchTransaction($paymentId);
            if (($status['status'] ?? '') !== 'Completed') throw new RuntimeException('bKash has not confirmed this payment as completed.');
            $executed = $status['raw'] ?? $status;
        }
        $amount = number_format((float) ($executed['amount'] ?? 0), 2, '.', '');
        return [
            'success' => true,
            'reference' => $paymentId,
            'transaction_id' => (string) ($executed['trxID'] ?? ''),
            'amount' => $amount,
            'currency' => (string) ($executed['currency'] ?? 'BDT'),
            'status' => (string) ($executed['transactionStatus'] ?? ''),
            'raw' => $executed,
        ];
    }

    public function fetchTransaction(string $reference): array
    {
        $data = $this->api('/tokenized/checkout/payment/status', ['paymentID' => $reference]);
        return [
            'reference' => $reference,
            'transaction_id' => (string) ($data['trxID'] ?? ''),
            'amount' => number_format((float) ($data['amount'] ?? 0), 2, '.', ''),
            'currency' => (string) ($data['currency'] ?? 'BDT'),
            'status' => (string) ($data['transactionStatus'] ?? ''),
            'raw' => $data,
        ];
    }

    public function refund(string $reference, string $amount, string $currency, array $options = []): array
    {
        if (strtoupper($currency) !== 'BDT') throw new RuntimeException('bKash refunds are supported in BDT only.');
        return $this->api('/tokenized/checkout/payment/refund', [
            'paymentID' => $reference,
            'amount' => number_format((float) $amount, 2, '.', ''),
            'trxID' => (string) ($options['transaction_id'] ?? ''),
            'sku' => (string) ($options['sku'] ?? 'ResellNom'),
            'reason' => (string) ($options['reason'] ?? 'Customer refund'),
        ]);
    }
}

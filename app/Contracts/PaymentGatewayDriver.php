<?php

declare(strict_types=1);

namespace App\Contracts;

interface PaymentGatewayDriver
{
    /** @return array{checkout_url?:string,client_secret?:string,session_id?:string,reference:string,expires_at?:string} */
    public function createCheckout(array $invoice, array $customer, array $options = []): array;

    /** Verify authenticity and query the provider before returning a successful payment. */
    public function verifyWebhook(array $payload, array $headers): array;

    public function fetchTransaction(string $reference): array;

    public function refund(string $reference, string $amount, string $currency, array $options = []): array;
}
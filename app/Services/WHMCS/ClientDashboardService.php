<?php

declare(strict_types=1);

namespace App\Services\WHMCS;

use Throwable;

final class ClientDashboardService
{
    public function __construct(private readonly WHMCSClient $whmcs)
    {
    }

    public function overview(int $clientId): array
    {
        if ($clientId < 1) {
            throw new \InvalidArgumentException('A verified WHMCS client ID is required.');
        }

        $clientResponse = $this->safeCall('GetClientsDetails', ['clientid' => $clientId, 'stats' => false]);
        $client = is_array($clientResponse['client'] ?? null) ? $clientResponse['client'] : ($clientResponse ?? []);
        $products = $this->safeCall('GetClientsProducts', ['clientid' => $clientId]);
        $domains = $this->safeCall('GetClientsDomains', ['clientid' => $clientId]);
        $invoices = $this->safeCall('GetInvoices', ['userid' => $clientId, 'limitnum' => 10]);
        $tickets = $this->safeCall('GetTickets', ['clientid' => $clientId, 'limitnum' => 10]);

        $productRows = $this->rows($products['products']['product'] ?? []);
        $domainRows = $this->rows($domains['domains']['domain'] ?? []);
        $invoiceRows = $this->rows($invoices['invoices']['invoice'] ?? []);
        $ticketRows = $this->rows($tickets['tickets']['ticket'] ?? []);

        $activeServices = count(array_filter($productRows, static fn (array $row): bool =>
            strtolower((string) ($row['status'] ?? '')) === 'active'
        ));
        $unpaidInvoices = count(array_filter($invoiceRows, static fn (array $row): bool =>
            strtolower((string) ($row['status'] ?? '')) === 'unpaid'
        ));
        $openTickets = count(array_filter($ticketRows, static fn (array $row): bool =>
            !in_array(strtolower((string) ($row['status'] ?? '')), ['closed', 'answered'], true)
        ));

        return [
            'client' => $client ?? [],
            'services' => $productRows,
            'domains' => $domainRows,
            'invoices' => $invoiceRows,
            'tickets' => $ticketRows,
            'stats' => [
                'services' => $activeServices,
                'domains' => count($domainRows),
                'unpaid_invoices' => $unpaidInvoices,
                'open_tickets' => $openTickets,
            ],
            'api_errors' => [
                'services' => $products === null,
                'domains' => $domains === null,
                'invoices' => $invoices === null,
                'tickets' => $tickets === null,
            ],
        ];
    }

    private function safeCall(string $action, array $parameters): ?array
    {
        try {
            return $this->whmcs->call($action, $parameters);
        } catch (Throwable $exception) {
            report($exception);
            return null;
        }
    }

    private function rows(mixed $value): array
    {
        if (!is_array($value) || $value === []) {
            return [];
        }

        // WHMCS may return a single record as an associative object.
        if (array_is_list($value)) {
            return array_values(array_filter($value, 'is_array'));
        }

        return [$value];
    }
}

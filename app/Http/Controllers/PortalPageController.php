<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WHMCS\ClientDashboardService;
use App\Services\WHMCS\WHMCSClient;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PortalPageController
{
    private function accountData(Request $request, ClientDashboardService $dashboard): array
    {
        $clientId = (int) $request->session()->get('whmcs_client_id');
        return array_merge($dashboard->overview($clientId), ['clientId' => $clientId]);
    }

    public function services(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.services', $this->accountData($request, $dashboard));
    }

    public function serviceDetails(Request $request, ClientDashboardService $dashboard, WHMCSClient $whmcs, int $service): View
    {
        abort_unless($service > 0, 404);
        $data = $this->accountData($request, $dashboard);
        $record = collect($data['services'])->first(
            static fn (array $item): bool => (int) ($item['id'] ?? $item['serviceid'] ?? 0) === $service
        );
        abort_unless(is_array($record), 404);

        $currencyInfo = null;
        try {
            $currencyResponse = $whmcs->call('GetCurrencies');
            $currencyRows = $currencyResponse['currencies']['currency'] ?? [];
            if (isset($currencyRows['id']) || isset($currencyRows['code'])) {
                $currencyRows = [$currencyRows];
            }
            $serviceCurrency = (string) ($record['currency'] ?? '');
            foreach (is_array($currencyRows) ? $currencyRows : [] as $currencyRow) {
                if (!is_array($currencyRow)) {
                    continue;
                }
                if ($serviceCurrency !== '' && in_array($serviceCurrency, [
                    (string) ($currencyRow['id'] ?? ''),
                    (string) ($currencyRow['code'] ?? ''),
                ], true)) {
                    $currencyInfo = $currencyRow;
                    break;
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return view('portal/service-details', [
            'service' => $record,
            'serviceId' => $service,
            'clientId' => $data['clientId'],
            'currencyInfo' => $currencyInfo,
        ]);
    }

    public function domains(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.domains', $this->accountData($request, $dashboard));
    }

    public function domainDetails(Request $request, ClientDashboardService $dashboard, int $domain): View
    {
        abort_unless($domain > 0, 404);
        $data = $this->accountData($request, $dashboard);
        $record = collect($data['domains'])->first(
            static fn (array $item): bool => (int) ($item['id'] ?? $item['domainid'] ?? 0) === $domain
        );
        abort_unless(is_array($record), 404);

        return view('portal.domain-details', ['domain' => $record, 'domainId' => $domain]);
    }

    public function invoices(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.invoices', $this->accountData($request, $dashboard));
    }

    public function support(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.support', $this->accountData($request, $dashboard));
    }
}

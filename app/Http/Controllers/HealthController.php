<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WHMCS\WHMCSClient;
use Illuminate\Http\JsonResponse;
use Throwable;

final class HealthController
{
    public function whmcs(WHMCSClient $client): JsonResponse
    {
        try {
            $result = $client->healthCheck();

            return response()->json([
                'status' => 'ok',
                'service' => 'whmcs-api',
                'currency_count' => count($result['currencies']['currency'] ?? []),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'unavailable',
                'service' => 'whmcs-api',
            ], 503);
        }
    }
}

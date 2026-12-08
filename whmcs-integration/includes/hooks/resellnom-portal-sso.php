<?php
/**
 * ResellNom Laravel Portal SSO bridge for WHMCS.
 *
 * Install this file in WHMCS: includes/hooks/resellnom-portal-sso.php
 * Set the same random shared secret in this file and Laravel .env:
 * WHMCS_SSO_SECRET="..."
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

add_hook('ClientAreaPrimaryNavbar', 1, function ($primaryNavbar) {
    $clientId = isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : 0;

    if ($clientId < 1 || !is_object($primaryNavbar)) {
        return;
    }

    // Replace this placeholder with the exact same 64+ character secret in Laravel .env.
    $sharedSecret = 'REPLACE_WITH_A_RANDOM_SECRET_OF_AT_LEAST_64_CHARACTERS';

    if (strlen($sharedSecret) < 48 || str_contains($sharedSecret, 'REPLACE_WITH_')) {
        return;
    }

    $timestamp = time();
    $nonce = bin2hex(random_bytes(16));
    $payload = $clientId . '|' . $timestamp . '|' . $nonce;
    $signature = hash_hmac('sha256', $payload, $sharedSecret);

    $query = http_build_query([
        'client_id' => $clientId,
        'timestamp' => $timestamp,
        'nonce' => $nonce,
        'signature' => $signature,
    ], '', '&', PHP_QUERY_RFC3986);

    $portalUrl = 'https://billing.resellnom.com/sso/consume?' . $query;

    $primaryNavbar->addChild('resellnomPortalDashboard', [
        'label' => 'ResellNom Dashboard',
        'uri' => $portalUrl,
        'order' => 5,
    ]);
});

<?php
/**
 * ResellNom Client Portal — WHMCS Client Area SSO bridge.
 *
 * Install as WHMCS_ROOT/includes/hooks/resellnom-portal-sso.php.
 * Replace the shared-secret placeholder with the exact value saved in the
 * ResellNom Portal installer. Never commit a real secret to source control.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

$portalBaseUrl = 'https://billing.resellnom.com';
$sharedSecret = 'REPLACE_WITH_THE_EXACT_96_CHARACTER_SSO_SECRET_FROM_THE_PORTAL_INSTALLER';

add_hook('ClientAreaPrimaryNavbar', 1, function ($primaryNavbar) use ($portalBaseUrl, $sharedSecret) {
    if (!is_object($primaryNavbar) || !method_exists($primaryNavbar, 'addChild')) {
        return;
    }

    // WHMCS exposes client context only for an authenticated client session.
    $client = Menu::context('client');
    if (is_object($client)) {
        $clientId = (int) ($client->id ?? 0);
    } elseif (is_array($client)) {
        $clientId = (int) ($client['id'] ?? 0);
    } else {
        $clientId = 0;
    }

    if ($clientId < 1 || strlen($sharedSecret) < 48 ||
        strpos($sharedSecret, 'REPLACE_WITH_') === 0) {
        return;
    }

    if (parse_url($portalBaseUrl, PHP_URL_SCHEME) !== 'https' ||
        parse_url($portalBaseUrl, PHP_URL_HOST) !== 'billing.resellnom.com') {
        return;
    }

    try {
        $timestamp = time();
        $nonce = bin2hex(random_bytes(16));
        $payload = $clientId . '|' . $timestamp . '|' . $nonce;
        $signature = hash_hmac('sha256', $payload, $sharedSecret);
        $query = http_build_query(array(
            'client_id' => $clientId,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature,
        ), '', '&', PHP_QUERY_RFC3986);

        $primaryNavbar->addChild('resellnomPortalDashboard', array(
            'label' => 'ResellNom Client Portal',
            'uri' => rtrim($portalBaseUrl, '/') . '/sso/consume?' . $query,
            'order' => 5,
        ));
    } catch (Throwable $exception) {
        // Fail closed: do not create an unsigned SSO link.
        logActivity('ResellNom Portal SSO: secure login link generation failed.');
    }
});


/**
 * Send authenticated customers from the WHMCS client-area landing page to the
 * branded portal. Other WHMCS pages (invoices, tickets, password reset, etc.)
 * remain available directly.
 */
add_hook('ClientAreaPage', 1, function ($vars) use ($portalBaseUrl, $sharedSecret) {
    $filename = (string) ($vars['filename'] ?? '');
    $action = (string) ($_GET['action'] ?? '');

    if ($filename !== 'clientarea' || $action !== '') {
        return;
    }

    $client = Menu::context('client');
    if (is_object($client)) {
        $clientId = (int) ($client->id ?? 0);
    } elseif (is_array($client)) {
        $clientId = (int) ($client['id'] ?? 0);
    } else {
        $clientId = 0;
    }

    if ($clientId < 1 || strlen($sharedSecret) < 48 ||
        strpos($sharedSecret, 'REPLACE_WITH_') === 0) {
        return;
    }

    try {
        $timestamp = time();
        $nonce = bin2hex(random_bytes(16));
        $payload = $clientId . '|' . $timestamp . '|' . $nonce;
        $signature = hash_hmac('sha256', $payload, $sharedSecret);
        $query = http_build_query(array(
            'client_id' => $clientId,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature,
        ), '', '&', PHP_QUERY_RFC3986);

        header('Location: ' . rtrim($portalBaseUrl, '/') . '/sso/consume?' . $query, true, 302);
        exit;
    } catch (Throwable $exception) {
        logActivity('ResellNom Portal SSO: automatic redirect link generation failed.');
    }
});

<?php
/**
 * ResellNom Client Portal — WHMCS Client Area SSO link.
 *
 * Install this file as:
 *   WHMCS_ROOT/includes/hooks/resellnom-portal-sso.php
 *
 * Configure $sharedSecret with the exact same 96-character secret saved
 * in the ResellNom Client Portal installer. Never commit the real secret.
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

    // WHMCS only provides a client context for an authenticated client session.
    $client = Menu::context('client');
    if (is_object($client)) {
        $clientId = (int) ($client->id ?? 0);
    } elseif (is_array($client)) {
        $clientId = (int) ($client['id'] ?? 0);
    } else {
        $clientId = 0;
    }

    // Do not show an SSO link to guests or while the placeholder secret remains.
    if ($clientId < 1 || strlen($sharedSecret) < 48 ||
        strpos($sharedSecret, 'REPLACE_WITH_') === 0) {
        return;
    }

    $portalHost = parse_url($portalBaseUrl, PHP_URL_HOST);
    if (parse_url($portalBaseUrl, PHP_URL_SCHEME) !== 'https' ||
        $portalHost !== 'billing.resellnom.com') {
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

        $ssoUrl = rtrim($portalBaseUrl, '/') . '/sso/consume?' . $query;

        $primaryNavbar->addChild('resellnom-client-portal', array(
            'label' => 'Client Portal',
            'uri' => $ssoUrl,
            'order' => 99,
        ));
    } catch (Throwable $exception) {
        // Fail closed: never render an unsigned or partially generated SSO link.
        logActivity('ResellNom Portal SSO: unable to generate a secure login link.');
    }
});

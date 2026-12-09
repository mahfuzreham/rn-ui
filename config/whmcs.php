<?php

return [
    'base_url' => env('WHMCS_BASE_URL', 'https://my.resellnom.com'),
    'api_url' => env('WHMCS_API_URL', 'https://my.resellnom.com/includes/api.php'),
    'identifier' => env('WHMCS_IDENTIFIER'),
    'secret' => env('WHMCS_SECRET'),
    'verify_ssl' => (bool) env('WHMCS_VERIFY_SSL', true),
    'timeout' => (int) env('WHMCS_TIMEOUT', 20),
    'sso_enabled' => (bool) env('WHMCS_SSO_ENABLED', true),
    'sso_secret' => env('WHMCS_SSO_SECRET'),
    'allowed_host' => env('WHMCS_ALLOWED_HOST', 'my.resellnom.com'),
    'admin_password' => env('PORTAL_ADMIN_PASSWORD'),
    'student_discount_url' => env('WHMCS_STUDENT_DISCOUNT_URL'),
    'support_department_id' => env('WHMCS_SUPPORT_DEPARTMENT_ID'),
];

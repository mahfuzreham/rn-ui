<?php

declare(strict_types=1);

return [
    'source' => [
        'connection' => env('MIGRATION_SOURCE_CONNECTION', 'migration_source'),
        'database' => env('MIGRATION_SOURCE_DATABASE'),
        'prefix' => env('MIGRATION_SOURCE_PREFIX', 'tbl'),
        'read_only_required' => (bool) env('MIGRATION_SOURCE_READ_ONLY_REQUIRED', true),
    ],
    'inventory' => [
        'directory' => storage_path('app/migration/inventory'),
        'known_core_tables' => [
            'tblaccounts', 'tblactivitylog', 'tbladminlog', 'tbladmins',
            'tbladminperms', 'tblannouncements', 'tblbannedemails',
            'tblbillableitems', 'tblcalendar', 'tblcancelrequests',
            'tblclientgroups', 'tblclients', 'tblconfiguration',
            'tblcontacts', 'tblcredit', 'tblcurrencies', 'tbldomainpricing',
            'tbldomains', 'tblhosting', 'tblhostingaddons',
            'tblhostingconfigoptions', 'tblinvoiceitems', 'tblinvoices',
            'tblemails', 'tblemailtemplates', 'tblorders', 'tblpaymentgateways',
            'tblproducts', 'tblproductgroups', 'tblproductconfiggroups',
            'tblproductconfiglinks', 'tblproductconfigoptions',
            'tblproductconfigoptionssub', 'tblpromotions', 'tblpromotionproducts',
            'tblquotes', 'tblquoteitems', 'tblservers', 'tblservergroups',
            'tblsslorders', 'tblticketdepartments', 'tblticketnotes',
            'tblticketreplies', 'tbltickets', 'tbltransactionhistory',
            'tbltransactions', 'tblusers', 'tblusers_clients', 'tbluser_settings',
        ],
    ],
];
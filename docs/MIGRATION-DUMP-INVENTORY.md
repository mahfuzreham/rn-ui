# WHMCS SQL Dump Inventory

Confirmed source: WHMCS 9.0.1, SQL dump, table prefix tbl, custom addons present.

## Restore the dump

Restore into a separate empty MySQL database, never over the live WHMCS database:

    mysql -u MIGRATION_DB_USER -p MIGRATION_DB_NAME < /secure/path/whmcs-backup.sql

Use a dedicated SELECT-only database account. Do not put passwords in shell history or Git.

## Configure a separate Laravel connection

Add a connection named migration_source in config/database.php using these environment values. Do not reuse the target database connection.

    MIGRATION_SOURCE_CONNECTION=migration_source
    MIGRATION_SOURCE_DATABASE=restored_whmcs_dump
    MIGRATION_SOURCE_PREFIX=tbl
    MIGRATION_SOURCE_READ_ONLY_REQUIRED=true

    DB_MIGRATION_SOURCE_HOST=127.0.0.1
    DB_MIGRATION_SOURCE_PORT=3306
    DB_MIGRATION_SOURCE_DATABASE=restored_whmcs_dump
    DB_MIGRATION_SOURCE_USERNAME=read_only_user
    DB_MIGRATION_SOURCE_PASSWORD=REPLACE_LOCALLY

## Generate inventory

After adding the separate connection:

    php artisan config:clear
    php artisan resellnom:migration-inventory --confirm-source

For exact row counts (may be slow on large tables):

    php artisan resellnom:migration-inventory --confirm-source --exact-counts

The report is stored in storage/app/migration/inventory with restrictive permissions. It contains table names, row counts, engines, collations, columns and indexes, not row contents or credentials.

## Custom addon review

Tables using the tbl prefix but not in the initial known-core list are classified as custom_addon_or_unclassified. This is a discovery signal, not proof of addon ownership. Map every such table to its addon, relationships, sensitivity, retention rule and target module. Also identify tables with a different prefix and all referenced files. Unknown tables must not be silently skipped.

## Safety

The inventory command issues SELECT statements only. It does not import customer records, change WHMCS, create payments or update invoice status. Exact row counting can be expensive. Do not upload the SQL dump or customer data to GitHub or chat.

This is the inventory phase only. The actual importer must be designed after the source schema and custom addon mappings have been reviewed.

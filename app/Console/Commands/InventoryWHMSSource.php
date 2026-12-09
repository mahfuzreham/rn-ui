<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

final class InventoryWHMSSource extends Command
{
    protected $signature = 'resellnom:migration-inventory
        {--exact-counts : Run COUNT(*) for every table; can be slow}
        {--confirm-source : Confirm source is an isolated dump, not production}';

    protected $description = 'Create a read-only inventory of the restored WHMCS SQL dump';

    public function handle(): int
    {
        if (!$this->option('confirm-source')) {
            $this->components->error('Safety stop: restore the dump into an isolated database, then pass --confirm-source.');
            return self::FAILURE;
        }

        $connectionName = (string) config('migration.source.connection');
        $databaseName = (string) config('migration.source.database');
        $prefix = (string) config('migration.source.prefix');

        if ($databaseName === '' || !preg_match('/^[A-Za-z0-9_]+$/', $prefix)) {
            $this->components->error('Set MIGRATION_SOURCE_DATABASE and a valid MIGRATION_SOURCE_PREFIX.');
            return self::FAILURE;
        }

        try {
            $connection = DB::connection($connectionName);
            $connection->getPdo();

            if ($connection->getDriverName() !== 'mysql') {
                throw new RuntimeException('The migration source must be a MySQL-compatible restored dump.');
            }

            $databaseRow = $connection->selectOne('SELECT DATABASE() AS db_name, @@read_only AS read_only_mode');
            if (($databaseRow->db_name ?? null) !== $databaseName) {
                throw new RuntimeException('Connected database does not match MIGRATION_SOURCE_DATABASE.');
            }

            if (config('migration.source.read_only_required') && (int) ($databaseRow->read_only_mode ?? 0) !== 1) {
                $this->components->warn('Server is not globally read-only. Grant this connection SELECT-only privileges.');
            }

            $rows = $connection->select(
                'SELECT TABLE_NAME, TABLE_ROWS, ENGINE, TABLE_COLLATION
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = ?
                 ORDER BY TABLE_NAME',
                [$databaseName]
            );

            $knownCore = array_flip(config('migration.inventory.known_core_tables', []));
            $tables = [];
            $totalExactRows = 0;

            foreach ($rows as $row) {
                $tableName = (string) $row->TABLE_NAME;
                $classification = !str_starts_with($tableName, $prefix)
                    ? 'outside_configured_prefix'
                    : (isset($knownCore[$tableName]) ? 'known_whmcs_core' : 'custom_addon_or_unclassified');

                $item = [
                    'name' => $tableName,
                    'classification' => $classification,
                    'estimated_rows' => isset($row->TABLE_ROWS) ? (int) $row->TABLE_ROWS : null,
                    'engine' => $row->ENGINE ?? null,
                    'collation' => $row->TABLE_COLLATION ?? null,
                    'exact_rows' => null,
                    'columns' => [],
                    'indexes' => [],
                ];

                $item['columns'] = array_map(
                    static fn (object $column): array => [
                        'name' => $column->COLUMN_NAME,
                        'type' => $column->COLUMN_TYPE,
                        'nullable' => $column->IS_NULLABLE === 'YES',
                        'default' => $column->COLUMN_DEFAULT,
                        'key' => $column->COLUMN_KEY,
                    ],
                    $connection->select(
                        'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY
                         FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
                         ORDER BY ORDINAL_POSITION',
                        [$databaseName, $tableName]
                    )
                );

                $item['indexes'] = array_map(
                    static fn (object $index): array => [
                        'name' => $index->INDEX_NAME,
                        'column' => $index->COLUMN_NAME,
                        'unique' => (int) $index->NON_UNIQUE === 0,
                        'sequence' => (int) $index->SEQ_IN_INDEX,
                    ],
                    $connection->select(
                        'SELECT INDEX_NAME, COLUMN_NAME, NON_UNIQUE, SEQ_IN_INDEX
                         FROM information_schema.STATISTICS
                         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
                         ORDER BY INDEX_NAME, SEQ_IN_INDEX',
                        [$databaseName, $tableName]
                    )
                );

                if ($this->option('exact-counts')) {
                    $quote = chr(96);
                    $quotedTable = $quote.str_replace($quote, $quote.$quote, $tableName).$quote;
                    $count = (int) $connection->selectOne("SELECT COUNT(*) AS aggregate FROM {$quotedTable}")->aggregate;
                    $item['exact_rows'] = $count;
                    $totalExactRows += $count;
                }

                $tables[] = $item;
            }

            $report = [
                'format_version' => 1,
                'generated_at_utc' => now()->utc()->toIso8601String(),
                'source' => [
                    'database' => $databaseName,
                    'prefix' => $prefix,
                    'driver' => 'mysql',
                    'server_version' => $connection->selectOne('SELECT VERSION() AS version')->version ?? null,
                ],
                'summary' => [
                    'table_count' => count($tables),
                    'known_core_tables' => count(array_filter($tables, static fn (array $t): bool => $t['classification'] === 'known_whmcs_core')),
                    'custom_or_unclassified_tables' => count(array_filter($tables, static fn (array $t): bool => $t['classification'] === 'custom_addon_or_unclassified')),
                    'outside_prefix_tables' => count(array_filter($tables, static fn (array $t): bool => $t['classification'] === 'outside_configured_prefix')),
                    'exact_row_count_requested' => (bool) $this->option('exact-counts'),
                    'total_exact_rows' => $this->option('exact-counts') ? $totalExactRows : null,
                ],
                'tables' => $tables,
            ];

            $directory = (string) config('migration.inventory.directory');
            File::ensureDirectoryExists($directory, 0700, true);
            $path = $directory.'/whmcs-inventory-'.now()->utc()->format('Ymd-His').'.json';
            File::put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            @chmod($path, 0600);

            $this->components->info('WHMCS source inventory created.');
            $this->line('Tables: '.count($tables));
            $this->line('Known core: '.$report['summary']['known_core_tables']);
            $this->line('Custom/unclassified: '.$report['summary']['custom_or_unclassified_tables']);
            $this->line('Outside prefix: '.$report['summary']['outside_prefix_tables']);
            $this->line('Report: '.$path);
            $this->components->warn('Unclassified tables need manual addon mapping; do not ignore them.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->components->error('Inventory failed: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
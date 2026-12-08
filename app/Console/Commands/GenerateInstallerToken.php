<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class GenerateInstallerToken extends Command
{
    protected $signature = 'portal:installer-token';
    protected $description = 'Generate a one-time token for the ResellNom web installer';

    public function handle(): int
    {
        $path = storage_path('app/installer.token');
        $directory = dirname($path);

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            $this->error('Unable to create private installer storage.');
            return self::FAILURE;
        }

        $token = Str::random(64);
        if (file_put_contents($path, hash('sha256', $token), LOCK_EX) === false) {
            $this->error('Unable to write installer token.');
            return self::FAILURE;
        }

        @chmod($path, 0600);
        $this->newLine();
        $this->info('One-time installer token (copy it now; it will not be shown again):');
        $this->line($token);
        $this->newLine();
        $this->warn('Open https://billing.resellnom.com/install and enter this token.');
        return self::SUCCESS;
    }
}

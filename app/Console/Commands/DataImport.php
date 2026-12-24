<?php

namespace App\Console\Commands;

use App\Support\DataTransfer;
use Illuminate\Console\Command;

class DataImport extends Command
{
    protected $signature = 'data:import {--from= : Folder to import, default database/transfer} {--force : Do not ask}';

    protected $description = 'Replace the site content with an export (admin users and complaints are kept)';

    public function handle(): int
    {
        $dir = $this->option('from') ? base_path($this->option('from')) : database_path('transfer');
        if (! is_file($dir.'/data.json')) {
            $this->error('No data.json in '.$dir);

            return self::FAILURE;
        }

        foreach (DataTransfer::read($dir) as $table => $rows) {
            $this->line(str_pad($table, 20).count($rows));
        }
        if (! $this->option('force') && ! $this->confirm('Replace the content of THIS site with the rows above?')) {
            return self::FAILURE;
        }

        $backup = 'storage/app/data-backup-'.now()->format('Ymd-His');
        DataTransfer::export(base_path($backup));
        $this->info('Current content backed up to '.$backup);

        DataTransfer::import($dir);
        $this->info('Import finished.');

        return self::SUCCESS;
    }
}

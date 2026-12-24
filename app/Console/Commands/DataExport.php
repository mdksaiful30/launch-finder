<?php

namespace App\Console\Commands;

use App\Support\DataTransfer;
use Illuminate\Console\Command;

class DataExport extends Command
{
    protected $signature = 'data:export';

    protected $description = 'Save the site content and uploaded images to database/transfer';

    public function handle(): int
    {
        foreach (DataTransfer::export(database_path('transfer')) as $table => $rows) {
            $this->line(str_pad($table, 20).$rows);
        }
        $this->info('Exported to database/transfer');

        return self::SUCCESS;
    }
}

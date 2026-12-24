<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Moves the app's content (launches, routes, fares, menus …) and uploaded images
 * between two installations. Admin accounts, public complaints and framework
 * tables are never exported or replaced.
 */
class DataTransfer
{
    private const SKIP = [
        'users', 'password_reset_tokens', 'sessions', 'reports',
        'migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    public static function tables(): array
    {
        return array_values(array_diff(
            Schema::getTableListing(schema: DB::getDatabaseName(), schemaQualified: false),
            self::SKIP
        ));
    }

    /** Writes data.json and a copy of the uploads into $dir; returns row counts. */
    public static function export(string $dir): array
    {
        $data = [];
        foreach (self::tables() as $table) {
            $data[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
        }
        File::ensureDirectoryExists($dir);
        File::put($dir.'/data.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        File::deleteDirectory($dir.'/uploads');
        self::copyUploads(public_path('uploads'), $dir.'/uploads');

        return array_map('count', $data);
    }

    public static function read(string $dir): array
    {
        return json_decode(File::get($dir.'/data.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Replaces the content tables with the exported rows, all or nothing. */
    public static function import(string $dir): array
    {
        $data = self::read($dir);
        $tables = array_values(array_intersect(array_keys($data), self::tables()));

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($data, $tables) {
                foreach ($tables as $table) {
                    DB::table($table)->delete();
                }
                foreach ($tables as $table) {
                    $columns = array_flip(Schema::getColumnListing($table));
                    foreach (array_chunk($data[$table], 200) as $chunk) {
                        DB::table($table)->insert(array_map(fn ($row) => array_intersect_key($row, $columns), $chunk));
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        self::copyUploads($dir.'/uploads', public_path('uploads'));

        return array_map(fn ($table) => DB::table($table)->count(), array_combine($tables, $tables));
    }

    /** Adds and overwrites files; never deletes anything at the destination. */
    private static function copyUploads(string $from, string $to): void
    {
        if (! File::isDirectory($from)) {
            return;
        }
        foreach (File::allFiles($from) as $file) {
            $target = $to.'/'.str_replace('\\', '/', $file->getRelativePathname());
            File::ensureDirectoryExists(dirname($target));
            File::copy($file->getPathname(), $target);
        }
    }
}

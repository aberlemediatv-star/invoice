<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZipArchive;

class BackupApplicationCommand extends Command
{
    protected $signature = 'backup:application {--output= : Path to write zip (default: storage/app/backups)}';

    protected $description = 'Zip storage/app (excluding backups dir) for a coarse application backup.';

    public function handle(): int
    {
        $dir = storage_path('app');
        $outDir = $this->option('output') ?: storage_path('app/backups');
        if (! is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $zipFile = rtrim($outDir, '/').'/backup-'.now()->format('Y-m-d-His').'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Could not create zip.');

            return self::FAILURE;
        }

        $backupsReal = realpath($outDir) ?: $outDir;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $path = $file->getRealPath();
            if (str_starts_with($path, $backupsReal.DIRECTORY_SEPARATOR)) {
                continue;
            }

            $relative = ltrim(str_replace($dir.DIRECTORY_SEPARATOR, '', $path), DIRECTORY_SEPARATOR);
            $zip->addFile($path, $relative);
        }

        $zip->close();

        $this->info('Wrote '.$zipFile);

        return self::SUCCESS;
    }
}

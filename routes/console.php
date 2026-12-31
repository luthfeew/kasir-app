<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Process\Process;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('db:backup {--path=}', function () {
    $conn = config('database.connections.pgsql');
    $dir = storage_path('backups');

    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $file = $this->option('path') ?: $dir.'/backup-'.$conn['database'].'-'.date('Ymd-His').'.sql';
    $binary = env('PG_DUMP_BINARY', 'pg_dump');

    $process = new Process([
        $binary,
        '-h', $conn['host'],
        '-p', (string) $conn['port'],
        '-U', $conn['username'],
        '-d', $conn['database'],
        '-f', $file,
    ], null, ['PGPASSWORD' => $conn['password']]);

    $process->setTimeout(600);
    $process->run();

    if (! $process->isSuccessful()) {
        $this->error('Backup gagal: '.trim($process->getErrorOutput()));

        return 1;
    }

    $this->info('Backup tersimpan: '.$file);

    return 0;
})->purpose('Backup database PostgreSQL ke storage/backups');

Schedule::command('db:backup')->dailyAt('02:00');

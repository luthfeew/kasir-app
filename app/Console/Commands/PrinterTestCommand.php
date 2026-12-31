<?php

namespace App\Console\Commands;

use App\Http\Controllers\PrintController;
use Illuminate\Console\Command;

class PrinterTestCommand extends Command
{
    protected $signature = 'printer:test {message? : Pesan tambahan pada tes cetak}';

    protected $description = 'Tes koneksi/cetak printer sesuai konfigurasi PRINT_DRIVER';

    public function handle(): int
    {
        $result = PrintController::testPrint($this->argument('message'));
        $this->line('Driver : '.config('printing.driver'));
        $this->line('Koneksi: '.config('printing.connection').' / '.config('printing.printer_name').' / '.config('printing.host').':'.config('printing.port'));
        $this->line('Lebar  : '.config('printing.paper_width').'mm ('.PrintController::lineLength().' karakter)');

        if ($result['ok']) {
            $this->info($result['message']);

            return self::SUCCESS;
        }

        $this->error($result['message']);

        return self::FAILURE;
    }
}

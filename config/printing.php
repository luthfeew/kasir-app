<?php

$driver = env('PRINT_DRIVER');
if ($driver === null) {
    $driver = env('PRINT_ENABLED', false) ? 'escpos' : 'browser';
}

$paperWidth = (int) env('PRINT_PAPER_WIDTH', 58);
$defaultLineLength = $paperWidth >= 80 ? 48 : 32;

$parseLines = function ($value, array $default) {
    if ($value === null || $value === '') {
        return $default;
    }

    $lines = array_values(array_filter(array_map('trim', explode('|', (string) $value)), fn ($l) => $l !== ''));

    return $lines ?: $default;
};

return [

    /*
    |--------------------------------------------------------------------------
    | Printer Struk
    |--------------------------------------------------------------------------
    |
    | driver:
    | - browser  : struk dicetak lewat halaman struk + dialog print browser
    |              (paling mudah, cocok untuk printer apa pun yang terpasang di OS)
    | - escpos   : cetak langsung ke printer thermal (Windows shared queue /
    |              printer jaringan port 9100) via mike42/escpos-php
    | - disabled : tidak mencetak apa-apa
    |
    */

    'driver' => $driver,

    'connection' => env('PRINT_CONNECTION', 'windows'), // windows | network

    'printer_name' => env('PRINT_PRINTER_NAME', 'test'),

    'host' => env('PRINT_HOST', '127.0.0.1'),

    'port' => (int) env('PRINT_PORT', 9100),

    'paper_width' => $paperWidth, // 58 | 80 (mm)

    'line_character_length' => (int) env('PRINT_LINE_LENGTH', $defaultLineLength),

    'header_lines' => $parseLines(env('PRINT_HEADER_LINES'), ['Toko SiMas', 'Jl. Toyareka Raya']),

    'footer_lines' => $parseLines(env('PRINT_FOOTER_LINES'), ['Terima kasih telah berbelanja', 'Insya Allah Penuh Berkah']),

    'cut' => (bool) env('PRINT_CUT', true),

    // Kompatibilitas dengan konfigurasi lama
    'enabled' => (bool) env('PRINT_ENABLED', $driver === 'escpos'),

];

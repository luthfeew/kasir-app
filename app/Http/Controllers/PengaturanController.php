<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanController extends Controller
{
    /**
     * Baca konfigurasi printer dari config cache (tidak perlu restart server).
     */
    private function printerConfig(): array
    {
        return [
            'enabled' => (bool) config('printing.enabled'),
            'driver' => (string) config('printing.driver', 'browser'),
            'connection' => (string) config('printing.connection', 'windows'),
            'printer_name' => (string) config('printing.printer_name', 'test'),
            'host' => (string) config('printing.host', '127.0.0.1'),
            'port' => (int) config('printing.port', 9100),
            'paper_width' => (int) config('printing.paper_width', 58),
            'line_character_length' => (int) config('printing.line_character_length', 32),
            'header_lines' => config('printing.header_lines', []),
            'footer_lines' => config('printing.footer_lines', []),
            'cut' => (bool) config('printing.cut', true),
            'effective_enabled' => (bool) config('printing.enabled'),
        ];
    }

    public function index(): Response
    {
        return Inertia::render('Pengaturan', [
            'printer' => $this->printerConfig(),
        ]);
    }

    public function testPrint(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'message' => 'nullable|string|max:100',
        ]);

        $result = PrintController::testPrint($data['message'] ?? null);

        return back()->with(
            $result['ok'] ? 'success' : 'error',
            $result['message']
        );
    }
}

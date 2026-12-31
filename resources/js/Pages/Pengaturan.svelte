<script>
    import { router } from '@inertiajs/svelte';
    import AppLayout from '../layouts/AppLayout.svelte';
    import Card from '../components/Card.svelte';
    import Button from '../components/Button.svelte';

    let { printer } = $props();

    let testMessage = $state('');
    let testing = $state(false);

    function testPrint(event) {
        event.preventDefault();
        testing = true;
        router.post(
            '/pengaturan/test-print',
            { message: testMessage },
            {
                preserveScroll: true,
                onFinish: () => (testing = false),
            },
        );
    }

    let driver = $state(printer.driver);
    let connection = $state(printer.connection);
    let printerName = $state(printer.printer_name);
    let host = $state(printer.host);
    let port = $state(printer.port);
    let paperWidth = $state(printer.paper_width);
    let headerLines = $state((printer.header_lines ?? []).join('|'));
    let footerLines = $state((printer.footer_lines ?? []).join('|'));
    let cut = $state(printer.cut);

    const envText = $derived([
        `PRINT_DRIVER=${driver}`,
        `PRINT_CONNECTION=${connection}`,
        `PRINT_PRINTER_NAME=${connection === 'network' ? '*' : printerName}`,
        `PRINT_HOST=${host}`,
        `PRINT_PORT=${port}`,
        `PRINT_PAPER_WIDTH=${paperWidth}`,
        `PRINT_HEADER_LINES="${headerLines}"`,
        `PRINT_FOOTER_LINES="${footerLines}"`,
        `PRINT_CUT=${cut}`,
    ].join('\n'));
</script>

<AppLayout title="Pengaturan Printer">
    <div class="mx-auto max-w-4xl space-y-5">
        <Card title="Status Konfigurasi Aktif">
            <div class="grid grid-cols-1 gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                <div><span class="text-slate-500">Driver:</span> <span class="font-medium text-slate-800">{printer.driver}</span></div>
                <div><span class="text-slate-500">Aktif:</span> <span class="font-medium {printer.effective_enabled ? 'text-emerald-700' : 'text-amber-700'}">{printer.effective_enabled ? 'Ya' : 'Tidak'}</span></div>
                {#if printer.driver === 'escpos'}
                    <div><span class="text-slate-500">Koneksi:</span> <span class="font-medium text-slate-800">{printer.connection}</span></div>
                    <div><span class="text-slate-500">Tujuan:</span> <span class="font-medium text-slate-800">{printer.connection === 'network' ? `${printer.host}:${printer.port}` : printer.printer_name}</span></div>
                {/if}
                <div><span class="text-slate-500">Lebar kertas:</span> <span class="font-medium text-slate-800">{printer.paper_width}mm ({printer.line_character_length} karakter)</span></div>
                <div><span class="text-slate-500">Potong kertas:</span> <span class="font-medium text-slate-800">{printer.cut ? 'Ya' : 'Tidak'}</span></div>
            </div>
            <p class="mt-4 text-xs text-slate-500">
                Konfigurasi di atas dibaca dari file <code>.env</code>. Jika diubah, jalankan
                <code class="rounded bg-slate-100 px-1">php artisan config:clear</code>
                (atau <code class="rounded bg-slate-100 px-1">php artisan optimize:clear</code>).
            </p>
        </Card>

        <Card title="Tes Printer">
            <p class="mb-3 text-sm text-slate-600">
                {#if printer.driver === 'escpos'}
                    Mengirim teks uji langsung ke printer thermal sesuai konfigurasi aktif. Pastikan printer menyala dan terhubung.
                {:else if printer.driver === 'disabled'}
                    Driver printer sedang <strong>disabled</strong> — ubah <code class="rounded bg-slate-100 px-1">PRINT_DRIVER</code> ke <code class="rounded bg-slate-100 px-1">browser</code> atau <code class="rounded bg-slate-100 px-1">escpos</code> di <code>.env</code>.
                {:else}
                    Mode <strong>browser</strong> aktif. Tes cetak akan memeriksa konfigurasi; struk dicetak lewat dialog print browser dari halaman struk.
                {/if}
            </p>
            <form onsubmit={testPrint} class="flex flex-wrap items-end gap-2">
                <label class="min-w-[14rem] flex-1">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Pesan tambahan (opsional)</span>
                    <input
                        bind:value={testMessage}
                        maxlength="100"
                        placeholder="Contoh: Tes printer kasir pagi"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500"
                    />
                </label>
                <Button type="submit" loading={testing} disabled={printer.driver === 'disabled'}>
                    Tes Cetak
                </Button>
            </form>
        </Card>

        <Card title="Generator Konfigurasi .env">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Driver</span>
                    <select bind:value={driver} class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="browser">browser (paling mudah, dialog print browser)</option>
                        <option value="escpos">escpos (thermal langsung)</option>
                        <option value="disabled">disabled</option>
                    </select>
                </label>
                {#if driver === 'escpos'}
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Koneksi</span>
                        <select bind:value={connection} class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="windows">Windows (printer di-share)</option>
                            <option value="network">Network (LAN/WiFi, port 9100)</option>
                        </select>
                    </label>
                    {#if connection === 'windows'}
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Nama printer share (contoh: \\localhost\Thermal)</span>
                            <input bind:value={printerName} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </label>
                    {:else}
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Host / IP Printer</span>
                            <input bind:value={host} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Port</span>
                            <input type="number" bind:value={port} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </label>
                    {/if}
                {/if}
                <label class="block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Lebar kertas (mm)</span>
                    <select bind:value={paperWidth} class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value={58}>58mm (32 karakter)</option>
                        <option value={80}>80mm (48 karakter)</option>
                    </select>
                </label>
                <label class="block sm:col-span-2">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Baris Header (pisahkan dengan |)</span>
                    <input bind:value={headerLines} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
                <label class="block sm:col-span-2">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Baris Footer (pisahkan dengan |)</span>
                    <input bind:value={footerLines} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" bind:checked={cut} class="accent-emerald-600" /> Potong kertas setelah cetak (escpos)
                </label>
            </div>

            <div class="mt-4">
                <div class="mb-1.5 text-sm font-medium text-slate-700">Salin ke .env:</div>
                <pre class="overflow-x-auto rounded-xl bg-slate-900 p-4 text-xs leading-relaxed text-slate-100">{envText}</pre>
            </div>
        </Card>
    </div>
</AppLayout>

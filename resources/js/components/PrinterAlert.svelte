<script>
    import { onMount } from 'svelte';
    import { page } from '@inertiajs/svelte';
    import { Printer, PrinterCheck, X, TriangleAlert } from '@lucide/svelte';

    let { printer = null } = $props();

    const current = $derived(printer ?? page.props.flash?.print ?? null);
    let dismissed = $state(false);

    // Browser print: buka halaman struk di tab baru lalu otomatis dialog print.
    let lastUrl = null;
    let lastKey = null;

    function printUrl(info) {
        if (!info?.id) return null;
        if (info.type === 'penjualan' || info.type === 'refund') return `/struk/transaksi/${info.id}`;
        if (info.type === 'pelunasan') return `/struk/pelunasan/${info.id}`;
        if (info.type === 'tutup_kasir') return `/struk/tutup-kasir/${info.id}`;
        return null;
    }

    $effect(() => {
        const info = current;
        if (!info || info.ok === false) return;
        if (info.mode !== 'browser') return;

        const key = `${info.type}:${info.id}:${info.at ?? ''}`;
        if (key === lastKey) return;
        lastKey = key;

        const url = printUrl(info);
        if (!url) return;
        dismissed = false;
        window.open(url, '_blank');
    });

    const failed = $derived(current && current.ok === false && current.mode !== 'browser');
    const showManual = $derived(current && current.ok === false && current.mode === 'browser');
</script>

{#if current && !current.ok && !dismissed}
    <div class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 shadow-sm" role="alert">
        <div class="flex items-start gap-2">
            <TriangleAlert size={18} class="mt-0.5 shrink-0" />
            <div>
                {#if failed}
                    <strong>Printer gagal:</strong> {current.message || 'printer tidak dapat dihubungi.'}
                    {#if current.type && current.id}
                        {#each [printUrl(current)] as url}
                            {#if url}
                                <a href={url} target="_blank" class="ml-1 font-semibold underline">Cetak lewat browser</a>
                            {/if}
                        {/each}
                    {/if}
                {:else}
                    {current.message || 'Pencetakan gagal.'}
                {/if}
            </div>
        </div>
        <button type="button" class="opacity-60 hover:opacity-100" onclick={() => (dismissed = true)} aria-label="Tutup">
            <X size={16} />
        </button>
    </div>
{/if}

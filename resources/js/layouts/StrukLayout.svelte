<script>
    import { onMount } from 'svelte';

    let { paperWidth = 58, title = 'Struk', autoPrint = true, children } = $props();

    function doPrint() {
        window.print();
    }

    onMount(() => {
        if (!autoPrint) return;
        const t = setTimeout(() => window.print(), 400);
        return () => clearTimeout(t);
    });
</script>

<svelte:head>
    <title>{title} - Kasir SiMas</title>
    <style>
        {`
        @media print {
            @page { size: ${paperWidth}mm auto; margin: 0; }
            html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .struk-paper { box-shadow: none !important; margin: 0 !important; width: ${paperWidth}mm !important; max-width: ${paperWidth}mm !important; }
            .struk-wrap { padding: 0 !important; background: #fff !important; min-height: 0 !important; }
        }
        `}
    </style>
</svelte:head>

<div class="struk-wrap min-h-screen bg-slate-200 py-6">
    <div class="no-print mx-auto mb-4 flex w-full max-w-md items-center justify-between gap-2 px-3">
        <a href="/" class="rounded-lg bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-100">← Kembali</a>
        <button
            type="button"
            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700"
            onclick={doPrint}
        >
            Cetak Struk
        </button>
    </div>

    <div class="struk-paper mx-auto w-full max-w-sm bg-white px-4 py-5 font-mono text-[12px] leading-snug text-black shadow-lg" style="width: {paperWidth}mm">
        {@render children?.()}
    </div>
</div>

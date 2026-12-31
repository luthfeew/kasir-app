<script>
    import StrukLayout from '../../layouts/StrukLayout.svelte';

    let { struk } = $props();

    const rupiah = (n) => 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');
    const dashed = () => '-'.repeat(Math.max(24, struk.meta.line_length || 32));
    const solid = () => '='.repeat(Math.max(24, struk.meta.line_length || 32));
    const header = $derived(struk.meta?.header ?? []);
    const footer = $derived(struk.meta?.footer ?? []);
</script>

<StrukLayout paperWidth={struk.meta?.paper_width ?? 58} title="Tutup Kasir">
    <div class="text-center">
        {#if header[0]}
            <div class="text-sm font-bold">{header[0]}</div>
        {/if}
        {#each header.slice(1) as line}
            <div>{line}</div>
        {/each}
    </div>

    <div class="my-2 text-center font-bold">LAPORAN TUTUP KASIR</div>
    <div class="break-all">{solid()}</div>

    <div class="mt-1 space-y-0.5">
        <div>Kasir&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {struk.kasir}</div>
        <div>Waktu Buka : {struk.waktu_buka}</div>
        <div>Waktu Tutup: {struk.waktu_tutup}</div>
    </div>

    <div class="my-1">{dashed()}</div>

    <div class="space-y-0.5">
        {#snippet row(label, value, bold = false)}
            <div class="flex justify-between {bold ? 'font-bold' : ''}">
                <span>{label}</span>
                <span>{rupiah(value)}</span>
            </div>
        {/snippet}
        {@render row('Modal Awal', struk.modal_awal)}
        <div class="my-1">{dashed()}</div>
        {@render row('Total Penjualan', struk.total_penjualan)}
        {@render row('Terima Pembayaran', struk.terima_pembayaran)}
        <div class="my-1">{dashed()}</div>
        {@render row('Kas Masuk', struk.kas_masuk)}
        {@render row('Kas Keluar', struk.kas_keluar)}
        <div class="my-1">{dashed()}</div>
        {@render row('Hutang', struk.hutang)}
        {@render row('Pelunasan Hutang', struk.pelunasan)}
        {@render row('Refund', struk.refund)}
        <div class="my-1">{dashed()}</div>
        {@render row('Saldo Akhir', struk.saldo_akhir, true)}
        <div class="my-1">{dashed()}</div>
        <div class="flex justify-between">
            <span>Total Transaksi</span>
            <span>{struk.total_transaksi}</span>
        </div>
        <div class="flex justify-between">
            <span>Transaksi Hutang</span>
            <span>{struk.total_transaksi_hutang}</span>
        </div>
        <div class="my-1">{dashed()}</div>
        {@render row('Total Tunai Sistem', struk.tunai_sistem)}
        {@render row('Total Tunai Aktual', struk.tunai_aktual)}
        {@render row('Selisih', struk.selisih)}
    </div>

    <div class="my-1">{solid()}</div>

    <div class="text-center">
        {#each footer as line}
            <div>{line}</div>
        {/each}
    </div>
</StrukLayout>

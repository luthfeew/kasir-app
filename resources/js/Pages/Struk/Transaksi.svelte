<script>
    import StrukLayout from '../../layouts/StrukLayout.svelte';

    let { struk } = $props();

    const rupiah = (n) => 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');
    const dashed = () => '-'.repeat(Math.max(24, struk.meta.line_length || 32));
    const solid = () => '='.repeat(Math.max(24, struk.meta.line_length || 32));
    const header = $derived(struk.meta?.header ?? []);
    const footer = $derived(struk.meta?.footer ?? []);
</script>

<StrukLayout paperWidth={struk.meta?.paper_width ?? 58} title={`Struk ${struk.kode}`}>
    <div class="text-center">
        {#if header[0]}
            <div class="text-sm font-bold">{header[0]}</div>
        {/if}
        {#each header.slice(1) as line}
            <div>{line}</div>
        {/each}
    </div>

    <div class="my-2 text-center font-bold">{struk.is_refund ? 'STRUK REFUND' : 'STRUK PEMBAYARAN'}</div>

    <div class="break-all">{solid()}</div>

    <div class="mt-1 space-y-0.5">
        <div>No Nota : {struk.kode}</div>
        <div>Waktu&nbsp;&nbsp;: {struk.waktu}</div>
        <div>Kasir&nbsp;&nbsp;: {struk.kasir}</div>
        {#if struk.pelanggan}
            <div>Pembeli : {struk.pelanggan}</div>
        {/if}
        {#if struk.alasan}
            <div>Alasan&nbsp;&nbsp;: {struk.alasan}</div>
        {/if}
    </div>

    <div class="my-1">{dashed()}</div>

    <div class="space-y-0.5">
        {#each struk.items as item}
            <div class="font-medium">{item.jumlah} × {item.nama}</div>
            <div class="flex justify-between">
                <span class="text-[10px]">@ {rupiah(item.harga_satuan)}</span>
                <span>{rupiah(item.harga_total)}</span>
            </div>
        {/each}
    </div>

    <div class="my-1">{dashed()}</div>

    <div class="space-y-0.5">
        <div class="flex justify-between">
            <span>Subtotal {struk.jumlah_item} Produk</span>
            <span>{rupiah(struk.subtotal)}</span>
        </div>
        {#if !struk.is_refund && struk.diskon > 0}
            <div class="flex justify-between">
                <span>Diskon{#if struk.kode_voucher} ({struk.kode_voucher}){/if}</span>
                <span>-{rupiah(struk.diskon)}</span>
            </div>
        {/if}
        <div class="flex justify-between font-bold">
            <span>{struk.is_refund ? 'Total Refund' : 'Total Tagihan'}</span>
            <span>{rupiah(struk.total_tagihan)}</span>
        </div>
    </div>

    {#if !struk.is_refund}
        <div class="my-1">{dashed()}</div>
        <div class="space-y-0.5">
            {#each struk.pembayaran as p}
                <div class="flex justify-between">
                    <span>{p.label}</span>
                    <span>{rupiah(p.nominal)}</span>
                </div>
            {/each}
            {#if struk.hutang > 0}
                <div class="flex justify-between font-bold">
                    <span>Hutang</span>
                    <span>{rupiah(struk.hutang)}</span>
                </div>
            {:else}
                <div class="flex justify-between">
                    <span>Kembalian</span>
                    <span>{rupiah(struk.kembalian)}</span>
                </div>
            {/if}
        </div>
    {/if}

    <div class="my-1">{solid()}</div>

    <div class="text-center">
        {#each footer as line}
            <div>{line}</div>
        {/each}
    </div>
</StrukLayout>

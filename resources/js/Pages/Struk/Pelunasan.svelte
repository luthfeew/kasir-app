<script>
    import StrukLayout from '../../layouts/StrukLayout.svelte';

    let { struk } = $props();

    const rupiah = (n) => 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');
    const dashed = () => '-'.repeat(Math.max(24, struk.meta.line_length || 32));
    const solid = () => '='.repeat(Math.max(24, struk.meta.line_length || 32));
    const header = $derived(struk.meta?.header ?? []);
    const footer = $derived(struk.meta?.footer ?? []);
</script>

<StrukLayout paperWidth={struk.meta?.paper_width ?? 58} title={`Pelunasan ${struk.kode}`}>
    <div class="text-center">
        {#if header[0]}
            <div class="text-sm font-bold">{header[0]}</div>
        {/if}
        {#each header.slice(1) as line}
            <div>{line}</div>
        {/each}
    </div>

    <div class="my-2 text-center font-bold">BUKTI PEMBAYARAN HUTANG</div>
    <div class="break-all">{solid()}</div>

    <div class="mt-1 space-y-0.5">
        <div>No Nota : {struk.kode}</div>
        <div>Tanggal : {struk.tanggal}</div>
        <div>Kasir&nbsp;&nbsp;: {struk.kasir}</div>
        <div>Pembeli : {struk.pelanggan}</div>
    </div>

    <div class="my-1">{dashed()}</div>

    <div class="space-y-0.5">
        <div class="flex justify-between">
            <span>Total Belanja</span>
            <span>{rupiah(struk.total_belanja)}</span>
        </div>
        <div class="flex justify-between">
            <span>Total Hutang</span>
            <span>{rupiah(struk.total_hutang)}</span>
        </div>
        <div class="flex justify-between font-bold">
            <span>Dibayar</span>
            <span>{rupiah(struk.dibayar)}</span>
        </div>
        <div class="flex justify-between">
            <span>Sisa Hutang</span>
            <span>{rupiah(struk.sisa_hutang)}</span>
        </div>
        {#if struk.catatan}
            <div>Catatan : {struk.catatan}</div>
        {/if}
    </div>

    <div class="my-1">{solid()}</div>

    <div class="text-center">
        {#each footer as line}
            <div>{line}</div>
        {/each}
    </div>
</StrukLayout>

<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import { rupiah } from '../../lib/format.js';

    let { transaksi, details = [], refunds = [], isRefundable = false, bisaLihatLaba = false } = $props();
</script>

<AppLayout title="Detail Penjualan">
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <Link href="/penjualan" class="hover:text-emerald-700">Penjualan</Link>
            <span>/</span>
            <span class="text-slate-700">#{transaksi.kode}</span>
        </div>

        <Card title="Detail Penjualan">
            <div class="mb-4 grid grid-cols-1 gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2">
                <div><span class="text-slate-500">No Transaksi:</span> <span class="font-medium text-slate-800">#{transaksi.kode}</span></div>
                <div><span class="text-slate-500">Kasir:</span> <span class="font-medium text-slate-800">{transaksi.kasir}</span></div>
                <div><span class="text-slate-500">Waktu:</span> <span class="font-medium text-slate-800">{transaksi.waktu}</span></div>
                <div><span class="text-slate-500">Nama Pelanggan:</span> <span class="font-medium text-slate-800">{transaksi.nama}</span></div>
                <div>
                    <span class="text-slate-500">Status:</span>
                    {#if transaksi.is_refund}
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">Refund</span>
                    {:else if transaksi.status === 'batal'}
                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600" title={transaksi.alasan_batal ?? ''}>Batal</span>
                    {:else if transaksi.is_hutang && !transaksi.is_lunas}
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">Hutang</span>
                    {:else if transaksi.status === 'selesai'}
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Selesai</span>
                    {:else}
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">{transaksi.status}</span>
                    {/if}
                </div>
            </div>

            {#if transaksi.status === 'batal' && transaksi.alasan_batal}
                <div class="mb-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                    <strong>Alasan batal:</strong> {transaksi.alasan_batal}
                </div>
            {/if}

            {#if transaksi.status !== 'batal'}
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1.5">
                    {#if !transaksi.is_refund && transaksi.diskon > 0}
                        <div class="rounded-xl bg-rose-50 px-4 py-3">
                            <div class="text-xs text-rose-700">Diskon{transaksi.kode_voucher ? ` (${transaksi.kode_voucher})` : ''}</div>
                            <div class="font-semibold text-rose-800">-{rupiah(transaksi.diskon)}</div>
                        </div>
                    {/if}
                    {#if bisaLihatLaba}
                        <div class="rounded-xl bg-slate-50 px-4 py-3">
                            <div class="text-xs text-slate-500">HPP</div>
                            <div class="font-semibold text-slate-800">{rupiah(transaksi.hpp ?? 0)}</div>
                        </div>
                        <div class="rounded-xl {transaksi.laba >= 0 ? 'bg-emerald-50' : 'bg-rose-50'} px-4 py-3">
                            <div class="text-xs {transaksi.laba >= 0 ? 'text-emerald-700' : 'text-rose-700'}">{transaksi.is_refund ? 'Pengurang Laba' : 'Laba Kotor'}</div>
                            <div class="font-semibold {transaksi.laba >= 0 ? 'text-emerald-800' : 'text-rose-800'}">{rupiah(transaksi.laba ?? 0)}</div>
                        </div>
                    {/if}
                </div>
                <Link
                    href="/kasir"
                    class="rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200"
                >
                    Kembali ke Kasir
                </Link>
            </div>

            <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs text-slate-500">Total Tagihan</div>
                    <div class="font-semibold text-slate-800">{rupiah(transaksi.harga_total)}</div>
                </div>
                <div class="rounded-xl bg-emerald-50 px-4 py-3">
                    <div class="text-xs text-emerald-700">Dibayar ({transaksi.metode_bayar ?? 'tunai'})</div>
                    <div class="font-semibold text-emerald-800">{rupiah(transaksi.bayar)}</div>
                </div>
                <div class="rounded-xl {transaksi.hutang > 0 ? 'bg-rose-50' : 'bg-slate-50'} px-4 py-3">
                    <div class="text-xs {transaksi.hutang > 0 ? 'text-rose-700' : 'text-slate-500'}">
                        {transaksi.hutang > 0 ? 'Sisa Hutang' : 'Kembalian'}
                    </div>
                    <div class="font-semibold {transaksi.hutang > 0 ? 'text-rose-800' : 'text-slate-800'}">
                        {rupiah(transaksi.hutang > 0 ? transaksi.hutang : transaksi.kembalian)}
                    </div>
                </div>
            </div>
            {/if}

            {#if Array.isArray(transaksi.pembayaran) && transaksi.pembayaran.length > 1}
                <div class="mb-4 flex flex-wrap gap-2 text-xs">
                    {#each transaksi.pembayaran as bayar}
                        <span class="rounded-full bg-white px-3 py-1 font-medium text-emerald-800 shadow-sm">
                            {bayar.metode === 'qris' ? 'QRIS' : bayar.metode === 'transfer' ? 'Transfer' : 'Tunai'}:
                            {rupiah(bayar.nominal)}
                        </span>
                    {/each}
                </div>
            {/if}

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3">No</th>
                            <th class="py-2 pr-3">Nama Barang</th>
                            <th class="py-2 pr-3 text-right">Harga Satuan</th>
                            <th class="py-2 pr-3 text-right">QTY</th>
                            <th class="py-2 text-right">Harga Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each details as item, i (item.id)}
                            <tr class="border-b border-slate-100">
                                <td class="py-2 pr-3 text-slate-500">{i + 1}</td>
                                <td class="py-2 pr-3 font-medium text-slate-800">{item.nama}</td>
                                <td class="py-2 pr-3 text-right text-slate-600">
                                    {#if item.harga_jual !== item.harga_satuan}
                                        <del class="mr-1 text-slate-400">{rupiah(item.harga_jual)}</del>
                                    {/if}
                                    {rupiah(item.harga_satuan)}
                                </td>
                                <td class="py-2 pr-3 text-right text-slate-600">{Math.abs(item.jumlah_beli)}</td>
                                <td class="py-2 text-right font-medium text-slate-800">{rupiah(item.harga_total)}</td>
                            </tr>
                        {:else}
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">Tidak ada data</td></tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            {#if refunds.length}
                <div class="mt-6 border-t border-slate-100 pt-4">
                    <h4 class="mb-2 text-sm font-semibold text-slate-700">Riwayat Refund</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="text-left uppercase tracking-wide text-slate-500">
                                    <th class="py-1.5 pr-3">Kode</th>
                                    <th class="py-1.5 pr-3">Tanggal</th>
                                    <th class="py-1.5 pr-3">Kasir</th>
                                    <th class="py-1.5 pr-3">Metode</th>
                                    <th class="py-1.5 pr-3">Alasan</th>
                                    <th class="py-1.5 text-right">Total</th>
                                    <th class="py-1.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each refunds as r (r.id)}
                                    <tr class="border-t border-slate-100">
                                        <td class="py-1.5 pr-3 font-medium text-slate-700">{r.kode}</td>
                                        <td class="py-1.5 pr-3 text-slate-500">{r.tanggal}</td>
                                        <td class="py-1.5 pr-3 text-slate-600">{r.kasir}</td>
                                        <td class="py-1.5 pr-3 text-slate-600">{r.metode === 'qris' ? 'QRIS' : r.metode === 'transfer' ? 'Transfer' : 'Tunai'}</td>
                                        <td class="py-1.5 pr-3 text-slate-600">{r.alasan}</td>
                                        <td class="py-1.5 pr-3 text-right font-medium text-rose-600">{rupiah(r.total)}</td>
                                        <td class="py-1.5 text-right">
                                            <a
                                                href={'/struk/transaksi/' + r.id}
                                                target="_blank"
                                                class="text-xs font-medium text-sky-700 hover:underline"
                                            >
                                                Cetak
                                            </a>
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                </div>
            {/if}

                <div class="flex flex-wrap justify-end gap-2">
                    {#if transaksi.status !== 'batal'}
                        <a
                            href={'/struk/transaksi/' + transaksi.id}
                            target="_blank"
                            class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
                        >
                            Cetak Struk
                        </a>
                        <button
                            type="button"
                            class="inline-flex items-center rounded-lg bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200"
                            onclick={() => router.post('/penjualan/' + transaksi.id + '/cetak')}
                            title="Kirim langsung ke printer thermal (jika driver escpos aktif)"
                        >
                            Print Thermal
                        </button>
                    {/if}
                {#if isRefundable && !transaksi.is_refund}
                    <Link
                        href={'/penjualan/' + transaksi.id + '/refund'}
                        class="inline-flex items-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-rose-700"
                    >
                        Refund
                    </Link>
                {/if}
            </div>
        </Card>
    </div>
</AppLayout>



<script>
    import { Link, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Input from '../../components/Input.svelte';
    import Button from '../../components/Button.svelte';
    import { rupiah } from '../../lib/format.js';
    import { ArrowLeft, HandCoins, Wallet, History } from '@lucide/svelte';

    let { transaksi, riwayat = [] } = $props();

    const form = useForm({
        nominal: transaksi.sisa,
        catatan: '',
    });

    const persen = $derived(
        transaksi.total_hutang > 0
            ? Math.min(100, Math.round((transaksi.dibayar / transaksi.total_hutang) * 100))
            : 0,
    );

    function submit(event) {
        event.preventDefault();
        form.post('/kasir/hutang/' + transaksi.id + '/bayar', {
            preserveScroll: true,
            onSuccess: () => form.reset('nominal', 'catatan'),
        });
    }

    function bayarPenuh() {
        form.nominal = transaksi.sisa;
    }
</script>

<AppLayout title="Bayar Hutang">
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <Link href="/kasir" class="inline-flex items-center gap-1 hover:text-emerald-700">
                    <ArrowLeft size={15} /> Kembali ke Kasir
                </Link>
                <span>/</span>
                <span class="text-slate-700">#{transaksi.kode}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-3">
                <Card title="Informasi Hutang">
                    <div class="mb-4 grid grid-cols-1 gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2">
                        <div><span class="text-slate-500">No Transaksi:</span> <span class="font-medium text-slate-800">#{transaksi.kode}</span></div>
                        <div><span class="text-slate-500">Tanggal:</span> <span class="font-medium text-slate-800">{transaksi.tanggal}</span></div>
                        <div><span class="text-slate-500">Pembeli:</span> <span class="font-medium text-slate-800">{transaksi.nama}</span></div>
                        <div><span class="text-slate-500">Kasir:</span> <span class="font-medium text-slate-800">{transaksi.kasir}</span></div>
                    </div>

                    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-slate-50 px-4 py-3">
                            <div class="text-xs text-slate-500">Total Belanja</div>
                            <div class="font-semibold text-slate-800">{rupiah(transaksi.total_beli)}</div>
                        </div>
                        <div class="rounded-xl bg-emerald-50 px-4 py-3">
                            <div class="text-xs text-emerald-700">Sudah Dibayar</div>
                            <div class="font-semibold text-emerald-800">{rupiah(transaksi.dibayar)}</div>
                        </div>
                        <div class="rounded-xl bg-rose-50 px-4 py-3">
                            <div class="text-xs text-rose-700">Sisa Hutang</div>
                            <div class="font-semibold text-rose-800">{rupiah(transaksi.sisa)}</div>
                        </div>
                    </div>

                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {persen}%"></div>
                    </div>
                    <div class="mt-1 text-right text-xs text-slate-500">{persen}% terbayar</div>
                </Card>

                <Card title="Item Pembelian">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="py-2 pr-3">Nama Barang</th>
                                    <th class="py-2 pr-3 text-right">QTY</th>
                                    <th class="py-2 pr-3 text-right">Harga Satuan</th>
                                    <th class="py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each transaksi.items as item (item.id)}
                                    <tr class="border-b border-slate-100">
                                        <td class="py-2 pr-3 font-medium text-slate-800">{item.nama}</td>
                                        <td class="py-2 pr-3 text-right text-slate-600">{item.jumlah_beli}</td>
                                        <td class="py-2 pr-3 text-right text-slate-600">{rupiah(item.harga_satuan)}</td>
                                        <td class="py-2 text-right font-medium text-slate-800">{rupiah(item.harga_total)}</td>
                                    </tr>
                                {:else}
                                    <tr><td colspan="4" class="py-6 text-center text-slate-400">Tidak ada item</td></tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <div class="space-y-5 lg:col-span-2">
                <Card title="Catat Pembayaran">
                    <form onsubmit={submit} class="space-y-4">
                        <div class="rounded-xl bg-amber-50 px-4 py-3">
                            <div class="flex items-center gap-2 text-xs font-medium text-amber-700">
                                <HandCoins size={14} /> Sisa Hutang
                            </div>
                            <div class="mt-0.5 text-2xl font-bold text-amber-800">{rupiah(transaksi.sisa)}</div>
                        </div>

                        <Input
                            type="number"
                            name="nominal"
                            label="Jumlah Bayar (Rp)"
                            min="1"
                            max={transaksi.sisa}
                            bind:value={form.nominal}
                            error={form.errors.nominal}
                        />
                        <Input
                            name="catatan"
                            label="Catatan (opsional)"
                            bind:value={form.catatan}
                            error={form.errors.catatan}
                        />

                        <div class="flex gap-2">
                            <Button type="submit" disabled={form.processing}>
                                <Wallet size={16} /> {form.processing ? 'Menyimpan...' : 'Bayar'}
                            </Button>
                            <Button variant="secondary" onclick={bayarPenuh}>Bayar Penuh</Button>
                        </div>
                    </form>
                </Card>

                <Card title="Riwayat Pembayaran">
                    <div class="space-y-2.5">
                        {#each riwayat as p (p.id)}
                            <div class="rounded-xl border border-slate-100 px-3.5 py-2.5 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-slate-800">{rupiah(p.nominal)}</span>
                                    <span class="flex items-center gap-2 text-xs text-slate-400">
                                        {p.tanggal}
                                        <a href={'/struk/pelunasan/' + p.id} target="_blank" class="font-medium text-emerald-700 hover:underline">Cetak</a>
                                    </span>
                                </div>
                                <div class="mt-0.5 text-xs text-slate-500">
                                    Kasir: {p.kasir}{#if p.catatan} · {p.catatan}{/if}
                                </div>
                            </div>
                        {:else}
                            <div class="flex flex-col items-center py-4 text-center text-slate-400">
                                <History size={22} />
                                <p class="mt-1 text-xs">Belum ada pembayaran</p>
                            </div>
                        {/each}
                    </div>
                </Card>
            </div>
        </div>
    </div>
</AppLayout>

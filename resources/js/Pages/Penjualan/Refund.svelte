<script>
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Input from '../../components/Input.svelte';
    import Button from '../../components/Button.svelte';
    import { rupiah } from '../../lib/format.js';

    let { transaksi, details = [] } = $props();

    let jumlah = $state(Object.fromEntries(details.map((d) => [d.id, d.sisa])));

    const form = useForm({
        alasan_refund: '',
        metode_refund: 'tunai',
        items: [],
    });

    const totalRefund = $derived(
        details.reduce((sum, d) => sum + (Number(jumlah[d.id]) || 0) * d.harga_satuan, 0),
    );

    function submit(event) {
        event.preventDefault();
        form.items = details
            .map((d) => ({ detail_id: d.id, jumlah: Number(jumlah[d.id]) || 0 }))
            .filter((i) => i.jumlah > 0);
        form.post('/penjualan/' + transaksi.id + '/refund');
    }
</script>

<AppLayout title="Refund Penjualan">
    <div class="mx-auto max-w-4xl space-y-5">
        <Card title="Detail Refund">
            <div class="mb-4 grid grid-cols-1 gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2">
                <div><span class="text-slate-500">No Transaksi:</span> <span class="font-medium text-slate-800">#{transaksi.kode}</span></div>
                <div><span class="text-slate-500">Kasir:</span> <span class="font-medium text-slate-800">{transaksi.kasir}</span></div>
                <div><span class="text-slate-500">Waktu:</span> <span class="font-medium text-slate-800">{transaksi.waktu}</span></div>
                <div><span class="text-slate-500">Nama Pelanggan:</span> <span class="font-medium text-slate-800">{transaksi.nama}</span></div>
            </div>

            <form onsubmit={submit} class="space-y-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="py-2 pr-3">No</th>
                                <th class="py-2 pr-3">QTY Refund</th>
                                <th class="py-2 pr-3">Nama Barang</th>
                                <th class="py-2 text-right">Harga Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            {#each details as item, i (item.id)}
                                <tr class="border-b border-slate-100">
                                    <td class="py-2 pr-3 text-slate-500">{i + 1}</td>
                                    <td class="py-2 pr-3">
                                        <input
                                            type="number"
                                            min="0"
                                            max={item.sisa}
                                            bind:value={jumlah[item.id]}
                                            class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm outline-none focus:border-emerald-500"
                                        />
                                        <span class="ml-1 text-xs text-slate-400">dari {item.sisa}</span>
                                    </td>
                                    <td class="py-2 pr-3 font-medium text-slate-800">
                                        {item.nama}
                                        <div class="text-xs font-normal text-slate-500">{rupiah(item.harga_satuan)} / item</div>
                                    </td>
                                    <td class="py-2 text-right font-medium text-slate-800">
                                        {rupiah((Number(jumlah[item.id]) || 0) * item.harga_satuan)}
                                    </td>
                                </tr>
                            {:else}
                                <tr><td colspan="4" class="py-6 text-center text-slate-400">Tidak ada item yang bisa direfund</td></tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between rounded-xl bg-rose-50 px-4 py-3">
                    <span class="text-sm font-medium text-rose-700">Total Refund</span>
                    <span class="text-xl font-bold text-rose-800">{rupiah(totalRefund)}</span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <Input
                        name="alasan_refund"
                        label="Alasan Refund"
                        bind:value={form.alasan_refund}
                        error={form.errors.alasan_refund}
                    />
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Metode Refund</span>
                        <select
                            bind:value={form.metode_refund}
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                        >
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                        </select>
                        {#if form.errors.metode_refund}
                            <span class="mt-1 block text-xs text-rose-600">{form.errors.metode_refund}</span>
                        {/if}
                    </label>
                </div>

                {#if form.errors.items}
                    <p class="text-xs text-rose-600">{form.errors.items}</p>
                {/if}

                <div class="flex justify-end gap-2">
                    <Button type="submit" variant="danger" disabled={form.processing || totalRefund <= 0}>Refund</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>



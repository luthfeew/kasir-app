<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import StatCard from '../../components/StatCard.svelte';
    import { rupiah } from '../../lib/format.js';
    import { ArrowLeft, ReceiptText, Wallet, HandCoins } from '@lucide/svelte';

    let { pelanggan, ringkasan, transaksi = [], hutangAktif = [], kasir = false } = $props();

    const metodeLabel = (m) => (m === 'qris' ? 'QRIS' : m === 'transfer' ? 'Transfer' : m === 'split' ? 'Split' : 'Tunai');
</script>

<AppLayout title="Detail Pelanggan">
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <Link href="/pelanggan" class="inline-flex items-center gap-1 hover:text-emerald-700">
                    <ArrowLeft size={15} /> Pelanggan
                </Link>
                <span>/</span>
                <span class="text-slate-700">{pelanggan.nama}</span>
            </div>
            <div class="flex gap-2">
                <Link
                    href="/kasir"
                    class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700"
                >
                    Transaksi Baru
                </Link>
                <Link
                    href={'/pelanggan/' + pelanggan.id + '/edit'}
                    class="rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200"
                >
                    Edit Data
                </Link>
            </div>
        </div>

        <Card title="Informasi Pelanggan">
            <div class="grid grid-cols-1 gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2">
                <div><span class="text-slate-500">Nama:</span> <span class="font-medium text-slate-800">{pelanggan.nama}</span></div>
                <div><span class="text-slate-500">Telepon:</span> <span class="font-medium text-slate-800">{pelanggan.telepon}</span></div>
                <div class="sm:col-span-2"><span class="text-slate-500">Alamat:</span> <span class="font-medium text-slate-800">{pelanggan.alamat}</span></div>
            </div>
        </Card>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <StatCard title="Total Transaksi" tone="sky">
                {#snippet icon()}<ReceiptText size={20} />{/snippet}
                {ringkasan.total_transaksi}
            </StatCard>
            <StatCard title="Total Belanja" tone="emerald">
                {#snippet icon()}<Wallet size={20} />{/snippet}
                {rupiah(ringkasan.total_belanja)}
            </StatCard>
            <StatCard title="Sisa Hutang Aktif" tone="rose">
                {#snippet icon()}<HandCoins size={20} />{/snippet}
                {rupiah(ringkasan.total_hutang)}
            </StatCard>
        </div>

        {#if hutangAktif.length}
            <Card title="Hutang Aktif">
                <div class="space-y-2">
                    {#each hutangAktif as h (h.id)}
                        <div class="flex items-center justify-between rounded-xl border border-rose-100 bg-rose-50 px-4 py-2.5 text-sm">
                            <span class="font-medium text-rose-800">{h.kode}</span>
                            <span class="font-semibold text-rose-700">{rupiah(h.sisa)}</span>
                        </div>
                    {/each}
                </div>
            </Card>
        {/if}

        <Card title="Riwayat Transaksi">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2.5 pr-3">Kode</th>
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3">Metode</th>
                            <th class="py-2.5 pr-3">Status</th>
                            <th class="py-2.5 pr-3 text-right">Total</th>
                            <th class="py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each transaksi as t (t.id)}
                            <tr class="border-b border-slate-100">
                                <td class="py-2.5 pr-3 font-medium text-slate-800">{t.kode}</td>
                                <td class="py-2.5 pr-3 text-slate-500">{t.tanggal}</td>
                                <td class="py-2.5 pr-3 text-slate-600">{metodeLabel(t.metode)}</td>
                                <td class="py-2.5 pr-3">
                                    {#if t.is_hutang && !t.is_lunas}
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">Hutang</span>
                                    {:else}
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Lunas</span>
                                    {/if}
                                </td>
                                <td class="py-2.5 pr-3 text-right font-medium text-slate-800">{rupiah(t.total)}</td>
                                <td class="py-2.5 text-right">
                                    <a href={'/struk/transaksi/' + t.id} target="_blank" class="text-xs font-medium text-sky-700 hover:underline">Struk</a>
                                </td>
                            </tr>
                        {:else}
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada transaksi</td></tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</AppLayout>

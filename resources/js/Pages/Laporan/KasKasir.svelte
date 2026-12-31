<script>
    import { Link } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import { rupiah } from '../../lib/format.js';
    import { Plus, ArrowDown, ArrowUp } from '@lucide/svelte';

    let { sesi = null, data = [], masuk = 0, keluar = 0 } = $props();
</script>

<AppLayout title="Kas Kasir">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-slate-600">
                {#if sesi}
                    Sesi aktif mulai {sesi.waktu_mulai} · Saldo awal {rupiah(sesi.saldo_awal)}
                {:else}
                    Tidak ada sesi kasir aktif hari ini.
                {/if}
            </div>
            <Link
                href="/laporan/kas_kasir/create"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700 {!sesi
                    ? 'pointer-events-none opacity-50'
                    : ''}"
            >
                <Plus size={16} /> Tambah Transaksi
            </Link>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="flex items-center gap-4 rounded-2xl border border-emerald-200 bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <ArrowDown size={20} />
                </div>
                <div>
                    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Masuk</div>
                    <div class="text-lg font-semibold text-slate-800">{rupiah(masuk)}</div>
                </div>
            </div>
            <div class="flex items-center gap-4 rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <ArrowUp size={20} />
                </div>
                <div>
                    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Keluar</div>
                    <div class="text-lg font-semibold text-slate-800">{rupiah(keluar)}</div>
                </div>
            </div>
        </div>

        <Card title="Mutasi Kas">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2.5 pr-3">Nama Transaksi</th>
                            <th class="py-2.5 pr-3 text-right">Masuk</th>
                            <th class="py-2.5 pr-3 text-right">Keluar</th>
                            <th class="py-2.5 pr-3">Catatan</th>
                            <th class="py-2.5">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-slate-100 bg-slate-50/60">
                            <td class="py-2.5 pr-3 font-medium text-slate-700">Saldo Awal</td>
                            <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(sesi?.saldo_awal ?? 0)}</td>
                            <td class="py-2.5 pr-3 text-right text-slate-400">-</td>
                            <td class="py-2.5 pr-3 text-slate-400">-</td>
                            <td class="py-2.5 text-slate-500">{sesi?.waktu_mulai ?? '-'}</td>
                        </tr>
                        {#each data as item (item.id)}
                            <tr class="border-b border-slate-100">
                                <td class="py-2.5 pr-3 font-medium text-slate-700">{item.nama_transaksi}</td>
                                <td class="py-2.5 pr-3 text-right {item.jenis === 'masuk' ? 'text-emerald-700' : 'text-slate-400'}">
                                    {item.jenis === 'masuk' ? rupiah(item.nominal) : '-'}
                                </td>
                                <td class="py-2.5 pr-3 text-right {item.jenis === 'keluar' ? 'text-rose-600' : 'text-slate-400'}">
                                    {item.jenis === 'keluar' ? rupiah(item.nominal) : '-'}
                                </td>
                                <td class="py-2.5 pr-3 text-slate-600">{item.catatan ?? '-'}</td>
                                <td class="py-2.5 text-slate-500">{item.created_at}</td>
                            </tr>
                        {:else}
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada transaksi kas</td></tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</AppLayout>



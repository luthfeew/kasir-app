<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Pagination from '../../components/Pagination.svelte';
    import { rupiah } from '../../lib/format.js';
    import { Eye, Search } from '@lucide/svelte';

    let { transaksis = null, filters = {}, kasirList = [], isAdmin = false } = $props();

    let q = $state(filters.q ?? '');
    let status = $state(filters.status ?? '');
    let kasirId = $state(filters.kasir_id ?? '');
    let metode = $state(filters.metode ?? '');

    const rows = $derived(transaksis?.data ?? []);

    function cari(event) {
        event.preventDefault();
        const params = {};
        if (q) params.q = q;
        if (status) params.status = status;
        if (isAdmin && kasirId) params.kasir_id = kasirId;
        if (metode) params.metode = metode;
        router.get('/penjualan', params, { preserveState: true, replace: true });
    }

    function resetFilter() {
        q = '';
        status = '';
        kasirId = '';
        metode = '';
        router.get('/penjualan', {}, { preserveState: true, replace: true });
    }

    const exportUrl = $derived.by(() => {
        const qs = new URLSearchParams();
        if (q) qs.set('q', q);
        if (status) qs.set('status', status);
        if (isAdmin && kasirId) qs.set('kasir_id', kasirId);
        if (metode) qs.set('metode', metode);
        const s = qs.toString();
        return '/penjualan/export' + (s ? '?' + s : '');
    });
</script>

<AppLayout title="Penjualan">
    <Card title="Daftar Penjualan">
        <form onsubmit={cari} class="mb-4 flex flex-wrap items-end gap-2">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <Search size={15} />
                </span>
                <input
                    type="search"
                    bind:value={q}
                    placeholder="Cari kode / nama pembeli"
                    class="w-56 rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-emerald-500"
                />
            </div>
            <select bind:value={status} class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="selesai">Selesai</option>
                <option value="pending">Pending</option>
                <option value="batal">Batal</option>
            </select>
            <select bind:value={metode} class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Metode</option>
                <option value="tunai">Tunai</option>
                <option value="qris">QRIS</option>
                <option value="transfer">Transfer</option>
                <option value="split">Split</option>
            </select>
            {#if isAdmin}
                <select bind:value={kasirId} class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Kasir</option>
                    {#each kasirList as k (k.id)}
                        <option value={String(k.id)}>{k.nama}</option>
                    {/each}
                </select>
            {/if}
            <button type="submit" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                Filter
            </button>
            <button type="button" onclick={resetFilter} class="rounded-lg px-2.5 py-2 text-xs font-medium text-slate-500 hover:text-slate-700">Reset</button>
            <button type="button" onclick={() => window.print()} class="ml-auto rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Cetak / PDF</button>
            <a
                href={exportUrl}
                target="_blank"
                class="rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200"
            >
                Export CSV
            </a>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="py-2.5 pr-3">No</th>
                        <th class="py-2.5 pr-3">Kode</th>
                        <th class="py-2.5 pr-3">Nama</th>
                        <th class="py-2.5 pr-3">Kasir</th>
                        <th class="py-2.5 pr-3 text-right">Total</th>
                        <th class="py-2.5 pr-3">Waktu</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {#each rows as t, i (t.id)}
                        <tr class="border-b border-slate-100 hover:bg-slate-50/60">
                            <td class="py-2.5 pr-3 text-slate-500">{(transaksis.from ?? 1) + i}</td>
                            <td class="py-2.5 pr-3 font-medium text-slate-800">{t.kode}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{t.nama}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{t.kasir}</td>
                            <td class="py-2.5 pr-3 text-right font-medium text-slate-800">{rupiah(t.total)}</td>
                            <td class="py-2.5 pr-3 text-slate-500">{t.waktu}</td>
                            <td class="py-2.5 pr-3">
                                <div class="flex flex-wrap gap-1.5">
                                    {#if t.status === 'selesai'}
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Selesai</span>
                                    {:else if t.status === 'batal'}
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600" title={t.alasan_batal ?? ''}>Batal</span>
                                    {:else}
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">{t.status}</span>
                                    {/if}
                                    {#if t.is_hutang && t.status === 'selesai'}
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {t.is_lunas
                                            ? 'bg-emerald-100 text-emerald-700'
                                            : 'bg-rose-100 text-rose-700'}">{t.is_lunas ? 'Hutang Lunas' : 'Hutang'}</span>
                                    {/if}
                                    {#if t.is_refund}
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">Refund</span>
                                    {/if}
                                </div>
                            </td>
                            <td class="py-2.5 text-right">
                                <Link
                                    href={'/penjualan/' + t.id}
                                    class="inline-flex items-center rounded-lg bg-sky-100 p-2 text-sky-700 transition hover:bg-sky-200"
                                    aria-label="Detail"
                                >
                                    <Eye size={15} />
                                </Link>
                            </td>
                        </tr>
                    {:else}
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada data</td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
        <Pagination paginator={transaksis} />
    </Card>
</AppLayout>


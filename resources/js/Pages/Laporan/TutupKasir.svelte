<script>
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import { rupiah, today } from '../../lib/format.js';
    import { CalendarDays, LoaderCircle, X } from '@lucide/svelte';

    let { tanggalAwal = today(), tanggalAkhir = today(), kasirList = [] } = $props();

    let awal = $state(tanggalAwal);
    let akhir = $state(tanggalAkhir);
    let kasirId = $state('');
    let data = $state([]);
    let loading = $state(false);
    let error = $state('');

    let detailOpen = $state(false);
    let detailLoading = $state(false);
    let detailError = $state('');
    let kasDetail = $state(null);
    let detailSesiId = $state(null);

    async function muat() {
        loading = true;
        error = '';
        try {
            const qs = new URLSearchParams({ tanggal_awal: awal, tanggal_akhir: akhir });
            if (kasirId) qs.set('kasir_id', kasirId);
            const res = await fetch(`/laporan/api/tutup-kasir?${qs}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal memuat data tutup kasir.');
            const json = await res.json();
            data = json.data;
        } catch (e) {
            error = e.message;
        } finally {
            loading = false;
        }
    }

    let initialized = false;
    $effect(() => {
        if (initialized) return;
        initialized = true;
        muat();
    });

    // Setelah tutup kasir, print driver escpos sudah menangani sendiri;
    // untuk mode browser kasir bisa cetak ulang lewat tombol Detail Kas -> Cetak Laporan.

    const exportUrl = $derived.by(() => {
        const qs = new URLSearchParams({ tanggal_awal: awal, tanggal_akhir: akhir });
        if (kasirId) qs.set('kasir_id', kasirId);
        return '/laporan/export/tutup-kasir?' + qs.toString();
    });

    const totalSesi = $derived(data.reduce((s, d) => s + d.items.length, 0));

    async function lihatKas(sesiId) {
        detailOpen = true;
        detailSesiId = sesiId;
        detailLoading = true;
        detailError = '';
        kasDetail = null;
        try {
            const res = await fetch(`/laporan/api/kas-sesi?sesi_id=${sesiId}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal memuat detail kas sesi.');
            kasDetail = await res.json();
        } catch (e) {
            detailError = e.message;
        } finally {
            detailLoading = false;
        }
    }
</script>

<AppLayout title="Tutup Kasir">
    <div class="space-y-5">
        <Card>
            <div class="flex flex-wrap items-end gap-3">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <CalendarDays size={16} />
                    <input type="date" bind:value={awal} onchange={muat} class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" />
                    <span>s/d</span>
                    <input type="date" bind:value={akhir} onchange={muat} class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" />
                </label>
                {#if kasirList.length}
                    <label class="text-sm text-slate-600">
                        Kasir:
                        <select bind:value={kasirId} onchange={muat} class="ml-1 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                            <option value="">Semua Kasir</option>
                            {#each kasirList as k (k.id)}
                                <option value={String(k.id)}>{k.nama}</option>
                            {/each}
                        </select>
                    </label>
                {/if}
                <button
                    type="button"
                    class="ml-auto rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
                    onclick={muat}
                >
                    Tampilkan
                </button>
                <a
                    href={exportUrl}
                    target="_blank"
                    class="rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200"
                >
                    Export CSV
                </a>
                <button
                    type="button"
                    class="rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200"
                    onclick={() => window.print()}
                >
                    Cetak / PDF
                </button>
            </div>
        </Card>

        {#if error}
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</div>
        {/if}

        <Card title="Riwayat Tutup Kasir">
            {#if loading}
                <div class="mb-3 flex items-center gap-2 text-sm text-slate-500">
                    <LoaderCircle size={15} class="animate-spin" /> Memuat data...
                </div>
            {/if}
            <div class="mb-3 text-sm text-slate-500">{totalSesi} sesi kasir</div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3">Kasir</th>
                            <th class="py-2.5 pr-3">Waktu</th>
                            <th class="py-2.5 pr-3 text-right">Saldo Awal</th>
                            <th class="py-2.5 pr-3 text-right">Saldo Akhir</th>
                            <th class="py-2.5 pr-3">Status</th>
                            <th class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each data as day}
                            {#each day.items as item, i (item.id)}
                                <tr class="border-b border-slate-100">
                                    <td class="py-2.5 pr-3 font-medium text-slate-700">{i === 0 ? day.tanggal : ''}</td>
                                    <td class="py-2.5 pr-3 text-slate-600">{item.kasir}</td>
                                    <td class="py-2.5 pr-3 text-slate-500">{item.waktu_mulai} — {item.waktu_selesai ?? 'berjalan'}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(item.saldo_awal)}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">
                                        {item.saldo_akhir !== null ? rupiah(item.saldo_akhir) : '-'}
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {item.status === 'selesai'
                                            ? 'bg-emerald-100 text-emerald-700'
                                            : 'bg-amber-100 text-amber-700'}">
                                            {item.status === 'selesai' ? 'Selesai' : 'Berjalan'}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <button
                                            type="button"
                                            class="rounded-lg bg-sky-100 px-2.5 py-1.5 text-xs font-medium text-sky-700 transition hover:bg-sky-200"
                                            onclick={() => lihatKas(item.id)}
                                        >
                                            Detail Kas
                                        </button>
                                    </td>
                                </tr>
                            {/each}
                        {:else}
                            <tr><td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data</td></tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>
    </div>

    {#if detailOpen}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-5 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800">Detail Kas Sesi</h3>
                    <div class="flex items-center gap-2">
                        {#if detailSesiId}
                            <a
                                href={'/struk/tutup-kasir/' + detailSesiId}
                                target="_blank"
                                class="rounded-lg bg-emerald-100 px-2.5 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-200"
                            >
                                Cetak Laporan
                            </a>
                        {/if}
                        <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" onclick={() => (detailOpen = false)} aria-label="Tutup">
                            <X size={18} />
                        </button>
                    </div>
                </div>

                {#if detailLoading}
                    <div class="flex items-center gap-2 py-6 text-sm text-slate-500">
                        <LoaderCircle size={15} class="animate-spin" /> Memuat...
                    </div>
                {:else if detailError}
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{detailError}</div>
                {:else if kasDetail}
                    <div class="mb-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            <div class="text-xs text-slate-500">Kasir</div>
                            <div class="font-medium text-slate-800">{kasDetail.sesi.kasir}</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            <div class="text-xs text-slate-500">Saldo Awal</div>
                            <div class="font-medium text-slate-800">{rupiah(kasDetail.sesi.saldo_awal)}</div>
                        </div>
                        <div class="rounded-xl bg-emerald-50 px-3 py-2">
                            <div class="text-xs text-emerald-700">Kas Masuk</div>
                            <div class="font-medium text-emerald-800">{rupiah(kasDetail.masuk)}</div>
                        </div>
                        <div class="rounded-xl bg-rose-50 px-3 py-2">
                            <div class="text-xs text-rose-700">Kas Keluar</div>
                            <div class="font-medium text-rose-800">{rupiah(kasDetail.keluar)}</div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="py-2 pr-3">Nama Transaksi</th>
                                    <th class="py-2 pr-3 text-right">Nominal</th>
                                    <th class="py-2 pr-3">Catatan</th>
                                    <th class="py-2">Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each kasDetail.data as k (k.id)}
                                    <tr class="border-b border-slate-100">
                                        <td class="py-2 pr-3 font-medium text-slate-800">{k.nama_transaksi}</td>
                                        <td class="py-2 pr-3 text-right font-medium {k.jenis === 'masuk' ? 'text-emerald-700' : 'text-rose-600'}">
                                            {k.jenis === 'masuk' ? '+' : '-'} {rupiah(k.nominal)}
                                        </td>
                                        <td class="py-2 pr-3 text-slate-600">{k.catatan ?? '-'}</td>
                                        <td class="py-2 text-slate-500">{k.created_at}</td>
                                    </tr>
                                {:else}
                                    <tr><td colspan="4" class="py-6 text-center text-slate-400">Tidak ada mutasi kas pada sesi ini</td></tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                {/if}
            </div>
        </div>
    {/if}
</AppLayout>

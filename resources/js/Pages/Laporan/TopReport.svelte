<script>
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import StatCard from '../../components/StatCard.svelte';
    import { rupiah, today } from '../../lib/format.js';
    import { CalendarDays, Package, HandCoins } from '@lucide/svelte';

    let {
        tanggalAwal = today(),
        tanggalAkhir = today(),
        kategori = '',
        kasirList = [],
    } = $props();

    let awal = $state(tanggalAwal);
    let akhir = $state(tanggalAkhir);
    let kategoriId = $state(kategori ?? '');
    let kasirId = $state('');
    let data = $state({ items: [], totalProdukTerjual: 0, totalHargaTotal: 0, kategoriProduk: [] });
    let loading = $state(false);
    let error = $state('');
    let kategoriList = $state([]);

    async function muat() {
        loading = true;
        error = '';
        try {
            const qs = new URLSearchParams({
                tanggal_awal: awal,
                tanggal_akhir: akhir,
            });
            if (kategoriId) qs.set('kategori', kategoriId);
            if (kasirId) qs.set('kasir_id', kasirId);

            const res = await fetch(`/laporan/api/top-report?${qs}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal memuat data top report.');
            const json = await res.json();
            data = json;
            if (json.kategoriProduk && json.kategoriProduk.length) {
                kategoriList = json.kategoriProduk;
            }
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

    const exportUrl = $derived.by(() => {
        const qs = new URLSearchParams({ tanggal_awal: awal, tanggal_akhir: akhir });
        if (kategoriId) qs.set('kategori', kategoriId);
        if (kasirId) qs.set('kasir_id', kasirId);
        return '/laporan/export/top-report?' + qs.toString();
    });
</script>

<AppLayout title="Top Report">
    <div class="space-y-5">
        <Card>
            <div class="flex flex-wrap items-end gap-3">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <CalendarDays size={16} />
                    <input type="date" bind:value={awal} onchange={muat} class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" />
                    <span>s/d</span>
                    <input type="date" bind:value={akhir} onchange={muat} class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" />
                </label>
                <label class="text-sm text-slate-600">
                    Kategori:
                    <select bind:value={kategoriId} onchange={muat} class="ml-1 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                        <option value="">Semua Kategori</option>
                        {#each kategoriList as k}
                            <option value={String(k.id)}>{k.nama}</option>
                        {/each}
                    </select>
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

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <StatCard title="Total Produk Terjual" tone="emerald">
                {#snippet icon()}<Package size={20} />{/snippet}
                {data.totalProdukTerjual} Produk
            </StatCard>
            <StatCard title="Harga Total" tone="emerald">
                {#snippet icon()}<HandCoins size={20} />{/snippet}
                {rupiah(data.totalHargaTotal)}
            </StatCard>
        </div>

        <Card title="Produk Terlaris">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2.5 pr-3">No</th>
                            <th class="py-2.5 pr-3">Nama Produk</th>
                            <th class="py-2.5 pr-3 text-right">Produk Terjual</th>
                            <th class="py-2.5 text-right">Harga Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each data.items as item, i}
                            <tr class="border-b border-slate-100">
                                <td class="py-2.5 pr-3 text-slate-500">{i + 1}</td>
                                <td class="py-2.5 pr-3 font-medium text-slate-800">{item.nama_produk}</td>
                                <td class="py-2.5 pr-3 text-right text-slate-700">{item.produk_terjual}</td>
                                <td class="py-2.5 text-right text-slate-700">{rupiah(item.harga_total)}</td>
                            </tr>
                        {:else}
                            <tr><td colspan="4" class="py-8 text-center text-slate-400">Tidak ada data</td></tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</AppLayout>




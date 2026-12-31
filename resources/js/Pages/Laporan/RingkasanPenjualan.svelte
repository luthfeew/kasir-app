<script>
    import { Link } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import StatCard from '../../components/StatCard.svelte';
    import { rupiah, today } from '../../lib/format.js';
    import {
        CalendarDays,
        TrendingUp,
        Wallet,
        RotateCcw,
        HandCoins,
        ReceiptText,
        Package,
        Receipt,
    } from '@lucide/svelte';

    let {
        tanggalAwal = today(),
        tanggalAkhir = today(),
        rentang = 1,
        kasirList = [],
    } = $props();

    let awal = $state(tanggalAwal);
    let akhir = $state(tanggalAkhir);
    let mode = $state(String(rentang));
    let kasirId = $state('');

    let data = $state({
        totalPenjualan: 0,
        labaKotor: 0,
        terimaPembayaran: 0,
        sumRefund: 0,
        sumHutang: 0,
        sumPelunasan: 0,
        rataTransaksi: 0,
        totalTransaksi: 0,
        totalProdukTerjual: 0,
        listData: [],
    });
    let loading = $state(true);
    let error = $state('');

    const presets = [
        { value: '1', label: 'Hari Ini' },
        { value: '2', label: 'Kemarin' },
        { value: '3', label: '7 Hari Terakhir' },
        { value: '4', label: '30 Hari Terakhir' },
        { value: '5', label: 'Bulan Ini' },
        { value: '6', label: 'Bulan Lalu' },
        { value: '7', label: 'Tahun Ini' },
        { value: '0', label: 'Kustom' },
    ];

    function applyPreset(value) {
        mode = value;
        const now = new Date();
        const fmt = (d) => {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        };

        if (value === '1') {
            awal = fmt(now);
            akhir = fmt(now);
        } else if (value === '2') {
            const y = new Date(now);
            y.setDate(y.getDate() - 1);
            awal = fmt(y);
            akhir = fmt(y);
        } else if (value === '3') {
            const y = new Date(now);
            y.setDate(y.getDate() - 6);
            awal = fmt(y);
            akhir = fmt(now);
        } else if (value === '4') {
            const y = new Date(now);
            y.setDate(y.getDate() - 29);
            awal = fmt(y);
            akhir = fmt(now);
        } else if (value === '5') {
            awal = fmt(new Date(now.getFullYear(), now.getMonth(), 1));
            akhir = fmt(new Date(now.getFullYear(), now.getMonth() + 1, 0));
        } else if (value === '6') {
            awal = fmt(new Date(now.getFullYear(), now.getMonth() - 1, 1));
            akhir = fmt(new Date(now.getFullYear(), now.getMonth(), 0));
        } else if (value === '7') {
            awal = fmt(new Date(now.getFullYear(), 0, 1));
            akhir = fmt(new Date(now.getFullYear(), 11, 31));
        }
        muat();
    }

    async function muat() {
        loading = true;
        error = '';
        try {
            const qs = new URLSearchParams({
                tanggal_awal: awal,
                tanggal_akhir: akhir,
                rentang: mode,
            });
            if (kasirId) qs.set('kasir_id', kasirId);
            const res = await fetch(`/laporan/api/ringkasan?${qs}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal memuat data laporan.');
            data = await res.json();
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

    const cabang = $derived.by(() => {
        const map = new Map();
        for (const row of data.listData ?? []) {
            const key = String(row.tanggal ?? '');
            const idx = key.indexOf(' - ');
            const label = idx >= 0 ? key.slice(0, idx) : key;
            map.set(label, (map.get(label) ?? 0) + (Number(row.totalPenjualan) || 0));
        }
        return [...map.entries()].slice(-12).map(([label, total]) => ({ label, total }));
    });
    const maxCabang = $derived(Math.max(1, ...cabang.map((c) => c.total)));

    const exportUrl = $derived.by(() => {
        const qs = new URLSearchParams({
            tanggal_awal: awal,
            tanggal_akhir: akhir,
            rentang: mode,
        });
        if (kasirId) qs.set('kasir_id', kasirId);
        return '/laporan/export/ringkasan?' + qs.toString();
    });
</script>

<AppLayout title="Ringkasan Penjualan">
    <div class="space-y-5">
        <Card>
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex flex-wrap gap-1.5">
                    {#each presets as p}
                        <button
                            type="button"
                            class="rounded-lg px-3 py-1.5 text-xs font-medium transition {mode === p.value
                                ? 'bg-emerald-600 text-white'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}"
                            onclick={() => applyPreset(p.value)}
                        >
                            {p.label}
                        </button>
                    {/each}
                </div>
                <div class="ml-auto flex flex-wrap items-end gap-2">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <CalendarDays size={16} />
                        <input type="date" bind:value={awal} onchange={() => (mode = '0')} class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" />
                        <span>s/d</span>
                        <input type="date" bind:value={akhir} onchange={() => (mode = '0')} class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" />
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
                        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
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
            </div>
        </Card>

        {#if error}
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</div>
        {/if}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <StatCard title="Total Penjualan" tone="sky">
                {#snippet icon()}<ReceiptText size={20} />{/snippet}
                {rupiah(data.totalPenjualan)}
            </StatCard>
            <StatCard title="Laba Kotor" tone="emerald">
                {#snippet icon()}<TrendingUp size={20} />{/snippet}
                {rupiah(data.labaKotor)}
            </StatCard>
            <StatCard title="Terima Pembayaran" tone="emerald">
                {#snippet icon()}<Wallet size={20} />{/snippet}
                {rupiah(data.terimaPembayaran)}
            </StatCard>
            <StatCard title="Refund" tone="rose">
                {#snippet icon()}<RotateCcw size={20} />{/snippet}
                {rupiah(data.sumRefund)}
            </StatCard>
            <StatCard title="Hutang Baru" tone="amber">
                {#snippet icon()}<HandCoins size={20} />{/snippet}
                {rupiah(data.sumHutang)}
            </StatCard>
            <StatCard title="Pelunasan Hutang" tone="emerald">
                {#snippet icon()}<HandCoins size={20} />{/snippet}
                {rupiah(data.sumPelunasan ?? 0)}
            </StatCard>
            <StatCard title="Rata-Rata Transaksi" tone="sky">
                {#snippet icon()}<Receipt size={20} />{/snippet}
                {rupiah(data.rataTransaksi)}
            </StatCard>
            <StatCard title="Total Transaksi" tone="slate">
                {#snippet icon()}<ReceiptText size={20} />{/snippet}
                {data.totalTransaksi}
            </StatCard>
            <StatCard title="Total Produk Terjual" tone="slate">
                {#snippet icon()}<Package size={20} />{/snippet}
                {data.totalProdukTerjual}
            </StatCard>
        </div>

        {#if data.listData && data.listData.length}
            <Card title="Grafik Omzet per Periode">
                <div class="flex h-44 items-end gap-2 overflow-x-auto pb-1">
                    {#each cabang as c (c.label)}
                        <div class="flex h-full min-w-10 flex-1 flex-col items-center justify-end gap-1" title="{c.label}: {rupiah(c.total)}">
                            <div class="text-[10px] text-slate-500">{rupiah(c.total)}</div>
                            <div
                                class="w-full max-w-10 rounded-t bg-emerald-500/80 transition-all hover:bg-emerald-600"
                                style="height: {Math.max(4, Math.round((c.total / maxCabang) * 100))}%"
                            ></div>
                            <div class="text-[10px] text-slate-500">{c.label}</div>
                        </div>
                    {/each}
                </div>
            </Card>
        {/if}

        {#if data.listData && data.listData.length}
            <Card title="Rincian per Periode">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="py-2.5 pr-3">Waktu</th>
                                <th class="py-2.5 pr-3 text-right">Total Penjualan</th>
                                <th class="py-2.5 pr-3 text-right">Laba Kotor</th>
                                <th class="py-2.5 pr-3 text-right">Terima Pembayaran</th>
                                <th class="py-2.5 pr-3 text-right">Refund</th>
                                <th class="py-2.5 pr-3 text-right">Hutang Baru</th>
                                <th class="py-2.5 pr-3 text-right">Pelunasan</th>
                                <th class="py-2.5 pr-3 text-right">Rata-rata</th>
                                <th class="py-2.5 pr-3 text-right">Transaksi</th>
                                <th class="py-2.5 text-right">Produk</th>
                            </tr>
                        </thead>
                        <tbody>
                            {#each data.listData as row}
                                <tr class="border-b border-slate-100">
                                    <td class="py-2.5 pr-3 font-medium text-slate-700">{row.tanggal}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(row.totalPenjualan)}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(row.labaKotor)}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(row.terimaPembayaran)}</td>
                                    <td class="py-2.5 pr-3 text-right text-rose-600">{rupiah(row.sumRefund)}</td>
                                    <td class="py-2.5 pr-3 text-right text-amber-600">{rupiah(row.sumHutang)}</td>
                                    <td class="py-2.5 pr-3 text-right text-emerald-700">{rupiah(row.sumPelunasan ?? 0)}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(row.rataTransaksi)}</td>
                                    <td class="py-2.5 pr-3 text-right text-slate-700">{row.totalTransaksi}</td>
                                    <td class="py-2.5 text-right text-slate-700">{row.totalProdukTerjual}</td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            </Card>
        {/if}
    </div>
</AppLayout>




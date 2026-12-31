<script>
    import { Link } from '@inertiajs/svelte';
    import AppLayout from '../layouts/AppLayout.svelte';
    import Card from '../components/Card.svelte';
    import StatCard from '../components/StatCard.svelte';
    import { rupiah } from '../lib/format.js';
    import {
        DoorOpen,
        DoorClosed,
        CheckCircle2,
        Info,
        ShoppingCart,
        ReceiptText,
        Wallet,
        HandCoins,
        AlertTriangle,
    } from '@lucide/svelte';

    let {
        sesi = null,
        ringkasan = {
            totalPenjualan: 0,
            terimaPembayaran: 0,
            totalTransaksi: 0,
            totalProdukTerjual: 0,
            sumHutang: 0,
            kemarinTotalPenjualan: 0,
            kemarinTerimaPembayaran: 0,
            kemarinTotalTransaksi: 0,
            kemarinSumHutang: 0,
        },
        chart = [],
        lowStock = 0,
    } = $props();

    const aktif = $derived(!!sesi);
    const maxChart = $derived(Math.max(1, ...chart.map((c) => Number(c.penjualan) || 0)));

    function delta(now, before) {
        const a = Number(now) || 0;
        const b = Number(before) || 0;
        if (b === 0) return a > 0 ? { naik: true, text: 'baru' } : null;
        const pct = Math.round(((a - b) / b) * 100);
        if (pct === 0) return { naik: true, text: 'sama' };
        return { naik: pct > 0, text: `${pct > 0 ? '+' : ''}${pct}% vs kemarin` };
    }
    const deltaPenjualan = $derived(delta(ringkasan.totalPenjualan, ringkasan.kemarinTotalPenjualan));
    const deltaTransaksi = $derived(delta(ringkasan.totalTransaksi, ringkasan.kemarinTotalTransaksi));
    const deltaTerima = $derived(delta(ringkasan.terimaPembayaran, ringkasan.kemarinTerimaPembayaran));
</script>

<AppLayout title="Dashboard">
    <div class="space-y-5">
        <Card title="Status Kasir">
            {#if aktif}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                            <CheckCircle2 size={20} />
                        </div>
                        <div>
                            <div class="font-semibold text-emerald-800">Kasir Aktif</div>
                            <div class="text-sm text-slate-600">Waktu mulai: {sesi.waktu_mulai}</div>
                            <div class="text-sm text-slate-600">Saldo awal: {rupiah(sesi.saldo_awal)}</div>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Link
                            href="/kasir"
                            class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
                        >
                            <ShoppingCart size={16} /> Buka Kasir
                        </Link>
                        <Link
                            href="/tutup_kasir"
                            class="inline-flex items-center gap-2 rounded-lg bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200"
                        >
                            <DoorClosed size={16} /> Tutup
                        </Link>
                    </div>
                </div>
            {:else}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                            <Info size={20} />
                        </div>
                        <div>
                            <div class="font-semibold text-slate-800">Kasir Tidak Aktif</div>
                            <div class="text-sm text-slate-600">
                                Kasir tidak dapat melakukan transaksi. Silakan buka kasir terlebih dahulu.
                            </div>
                        </div>
                    </div>
                    <Link
                        href="/buka_kasir"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
                    >
                        <DoorOpen size={16} /> Buka Kasir
                    </Link>
                </div>
            {/if}
        </Card>

        {#if lowStock > 0}
            <Link
                href="/gudang/stok"
                class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800 transition hover:bg-amber-100"
            >
                <AlertTriangle size={18} />
                <span><strong>{lowStock} produk</strong> stoknya menipis (di bawah stok minimum). Klik untuk buka mutasi stok.</span>
            </Link>
        {/if}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard title="Penjualan Hari Ini" tone="sky">
                {#snippet icon()}<ReceiptText size={20} />{/snippet}
                {rupiah(ringkasan.totalPenjualan)}
                {#if deltaPenjualan}
                    <span class="text-xs {deltaPenjualan.naik ? 'text-emerald-600' : 'text-rose-600'}">{deltaPenjualan.naik ? '▲' : '▼'} {deltaPenjualan.text}</span>
                {/if}
            </StatCard>
            <StatCard title="Terima Pembayaran" tone="emerald">
                {#snippet icon()}<Wallet size={20} />{/snippet}
                {rupiah(ringkasan.terimaPembayaran)}
                {#if deltaTerima}
                    <span class="text-xs {deltaTerima.naik ? 'text-emerald-600' : 'text-rose-600'}">{deltaTerima.naik ? '▲' : '▼'} {deltaTerima.text}</span>
                {/if}
            </StatCard>
            <StatCard title="Transaksi Hari Ini" tone="slate">
                {#snippet icon()}<ShoppingCart size={20} />{/snippet}
                {ringkasan.totalTransaksi} ({ringkasan.totalProdukTerjual} produk)
                {#if deltaTransaksi}
                    <span class="text-xs {deltaTransaksi.naik ? 'text-emerald-600' : 'text-rose-600'}">{deltaTransaksi.naik ? '▲' : '▼'} {deltaTransaksi.text}</span>
                {/if}
            </StatCard>
            <StatCard title="Hutang Hari Ini" tone="amber">
                {#snippet icon()}<HandCoins size={20} />{/snippet}
                {rupiah(ringkasan.sumHutang)}
            </StatCard>
        </div>

        {#if chart.length}
            <Card title="Grafik Penjualan 7 Hari Terakhir">
                <div class="flex h-48 items-end gap-2 sm:gap-4">
                    {#each chart as day (day.label)}
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                            <div class="text-[10px] font-medium text-slate-500 sm:text-xs">{rupiah(day.penjualan)}</div>
                            <div
                                class="w-full max-w-12 rounded-t-lg bg-emerald-500/80 transition-all hover:bg-emerald-600"
                                style="height: {Math.max(4, Math.round(((Number(day.penjualan) || 0) / maxChart) * 100))}%"
                                title="{day.label}: {rupiah(day.penjualan)} ({day.transaksi} transaksi)"
                            ></div>
                            <div class="text-[10px] text-slate-500 sm:text-xs">{day.label}</div>
                        </div>
                    {/each}
                </div>
            </Card>
        {/if}
    </div>
</AppLayout>

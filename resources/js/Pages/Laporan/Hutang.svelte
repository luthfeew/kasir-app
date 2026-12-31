<script>
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import { rupiah } from '../../lib/format.js';

    let { transaksiHutang = [] } = $props();
    let selected = $state(null);

    const allItems = $derived(transaksiHutang.flatMap((g) => g.items.map((t) => ({ ...t, nama: g.nama }))));
    const totalSemua = $derived(transaksiHutang.reduce((sum, g) => sum + g.total_hutang, 0));
    const aging = $derived({
        d7: allItems.filter((t) => t.umur_hari <= 7).reduce((s, t) => s + t.hutang, 0),
        d30: allItems.filter((t) => t.umur_hari > 7 && t.umur_hari <= 30).reduce((s, t) => s + t.hutang, 0),
        lama: allItems.filter((t) => t.umur_hari > 30).reduce((s, t) => s + t.hutang, 0),
    });

    function waLink(group) {
        if (!group.telepon) return null;
        let phone = String(group.telepon).replace(/[^0-9]/g, '');
        if (phone.startsWith('0')) phone = '62' + phone.slice(1);
        const text = encodeURIComponent(
            `Halo ${group.nama}, kami mengingatkan bahwa terdapat sisa hutang sebesar ${rupiah(group.total_hutang)}. Mohon segera dilakukan pembayaran. Terima kasih.`,
        );
        return `https://wa.me/${phone}?text=${text}`;
    }
</script>

<AppLayout title="Hutang">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
            <div>
                <div class="text-xs font-medium uppercase tracking-wide text-amber-700">Total Piutang Berjalan</div>
                <div class="mt-0.5 text-2xl font-bold text-amber-900">{rupiah(totalSemua)}</div>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-sm text-amber-700">{transaksiHutang.length} pembeli</div>
                <a
                    href="/laporan/export/hutang"
                    target="_blank"
                    class="rounded-lg bg-white px-3.5 py-2 text-sm font-medium text-amber-800 shadow-sm transition hover:bg-amber-100"
                >
                    Export CSV
                </a>
                <button
                    type="button"
                    class="rounded-lg bg-white px-3.5 py-2 text-sm font-medium text-amber-800 shadow-sm transition hover:bg-amber-100"
                    onclick={() => window.print()}
                >
                    Cetak / PDF
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Umur 0–7 Hari</div>
                <div class="mt-1 text-lg font-semibold text-emerald-700">{rupiah(aging.d7)}</div>
            </div>
            <div class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Umur 8–30 Hari</div>
                <div class="mt-1 text-lg font-semibold text-amber-700">{rupiah(aging.d30)}</div>
            </div>
            <div class="rounded-2xl border border-rose-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Lebih dari 30 Hari</div>
                <div class="mt-1 text-lg font-semibold text-rose-700">{rupiah(aging.lama)}</div>
            </div>
        </div>

        <Card title="Laporan Hutang">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2.5 pr-3">Nama Pembeli</th>
                            <th class="py-2.5 pr-3">Telepon</th>
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3 text-right">Total Hutang</th>
                            <th class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each transaksiHutang as group}
                            <tr class="border-b border-slate-100">
                                <td class="py-2.5 pr-3 font-medium text-slate-800">{group.nama}</td>
                                <td class="py-2.5 pr-3 text-slate-600">{group.telepon ?? '-'}</td>
                                <td class="py-2.5 pr-3 text-slate-500">
                                    {group.items.map((t) => t.tanggal).join(', ')}
                                </td>
                                <td class="py-2.5 pr-3 text-right font-medium text-rose-600">{rupiah(group.total_hutang)}</td>
                                <td class="py-2.5 text-right">
                                    <div class="flex justify-end gap-1.5">
                                        {#if waLink(group)}
                                            <a
                                                href={waLink(group)}
                                                target="_blank"
                                                class="rounded-lg bg-emerald-100 px-2.5 py-1.5 text-xs font-medium text-emerald-700 transition hover:bg-emerald-200"
                                            >
                                                Ingatkan WA
                                            </a>
                                        {/if}
                                        <button
                                            type="button"
                                            class="rounded-lg bg-sky-100 px-2.5 py-1.5 text-xs font-medium text-sky-700 transition hover:bg-sky-200"
                                            onclick={() => (selected = selected === group.nama ? null : group.nama)}
                                        >
                                            {selected === group.nama ? 'Tutup' : 'Detail'}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            {#if selected === group.nama}
                                <tr class="bg-slate-50/70">
                                    <td colspan="5" class="px-3 py-3">
                                        <table class="w-full text-xs">
                                            <thead>
                                                <tr class="text-left uppercase tracking-wide text-slate-500">
                                                    <th class="py-1.5 pr-3">Kode</th>
                                                    <th class="py-1.5 pr-3">Tanggal</th>
                                                    <th class="py-1.5 pr-3 text-right">Umur</th>
                                                    <th class="py-1.5 pr-3 text-right">Total Beli</th>
                                                    <th class="py-1.5 pr-3 text-right">Total Hutang</th>
                                                    <th class="py-1.5 pr-3 text-right">Dibayar</th>
                                                    <th class="py-1.5 text-right">Sisa Hutang</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {#each group.items as t (t.id)}
                                                    <tr class="border-t border-slate-200/70">
                                                        <td class="py-1.5 pr-3 font-medium text-slate-700">{t.kode}</td>
                                                        <td class="py-1.5 pr-3 text-slate-500">{t.tanggal}</td>
                                                        <td class="py-1.5 pr-3 text-right {t.umur_hari > 30 ? 'font-medium text-rose-600' : 'text-slate-600'}">
                                                            {t.umur_hari} hari
                                                        </td>
                                                        <td class="py-1.5 pr-3 text-right text-slate-700">{rupiah(t.total_beli)}</td>
                                                        <td class="py-1.5 pr-3 text-right text-slate-700">{rupiah(t.total_hutang)}</td>
                                                        <td class="py-1.5 pr-3 text-right text-emerald-700">{rupiah(t.dibayar)}</td>
                                                        <td class="py-1.5 text-right font-medium text-rose-600">{rupiah(t.hutang)}</td>
                                                    </tr>
                                                {/each}
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            {/if}
                        {:else}
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Tidak ada hutang</td></tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</AppLayout>

<script>
    import { router, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../../layouts/AppLayout.svelte';
    import Card from '../../../components/Card.svelte';
    import Input from '../../../components/Input.svelte';
    import Select from '../../../components/Select.svelte';
    import Button from '../../../components/Button.svelte';
    import Pagination from '../../../components/Pagination.svelte';
    import { rupiah } from '../../../lib/format.js';
    import { AlertTriangle, Search, ArrowDown, ArrowUp } from '@lucide/svelte';

    let { produkList = [], mutasi = null, filters = { q: '' } } = $props();

    let q = $state(filters.q ?? '');
    let selectedProduk = $state('');
    let stokBaru = $state('');
    let alasan = $state('');

    const form = useForm({
        produk_id: '',
        stok_baru: '',
        alasan: '',
    });

    const lowStockItems = $derived(produkList.filter((p) => p.stok_menipis));

    const produkOptions = $derived(
        produkList.map((p) => ({
            value: String(p.id),
            label: `${p.nama} (${p.sku}) — stok ${p.stok} ${p.satuan}`,
        })),
    );

    function pilihProduk(id) {
        form.produk_id = id;
        const p = produkList.find((x) => String(x.id) === String(id));
        if (p) form.stok_baru = p.stok;
    }

    function submitOpname(event) {
        event.preventDefault();
        form.post('/gudang/stok/opname', {
            preserveScroll: true,
            onSuccess: () => form.reset('produk_id', 'stok_baru', 'alasan'),
        });
    }

    function cari(event) {
        event.preventDefault();
        router.get('/gudang/stok', { q }, { preserveState: true, replace: true });
    }

    const rows = $derived(mutasi?.data ?? []);
</script>

<AppLayout title="Mutasi Stok">
    <div class="space-y-5">
        {#if lowStockItems.length}
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <div class="flex items-center gap-2 font-semibold text-amber-800">
                    <AlertTriangle size={18} /> Stok Menipis ({lowStockItems.length} produk)
                </div>
                <div class="mt-2 flex flex-wrap gap-2">
                    {#each lowStockItems as p (p.id)}
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-amber-800 shadow-sm">
                            {p.nama}: {p.stok} {p.satuan} (min {p.stok_minimum})
                        </span>
                    {/each}
                </div>
            </div>
        {/if}

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <Card title="Stock Opname / Penyesuaian">
                <form onsubmit={submitOpname} class="space-y-4">
                    <Select
                        name="produk_id"
                        label="Produk"
                        placeholder="Pilih produk"
                        options={produkOptions}
                        value={form.produk_id}
                        onchange={(e) => pilihProduk(e.currentTarget.value)}
                        error={form.errors.produk_id}
                    />
                    <Input
                        type="number"
                        name="stok_baru"
                        label="Stok Baru (hasil hitung fisik)"
                        min="0"
                        bind:value={form.stok_baru}
                        error={form.errors.stok_baru}
                    />
                    <Input
                        name="alasan"
                        label="Alasan Penyesuaian"
                        bind:value={form.alasan}
                        error={form.errors.alasan}
                    />
                    <Button type="submit" loading={form.processing} disabled={!form.produk_id || form.stok_baru === ''}>
                        Simpan Stock Opname
                    </Button>
                </form>
            </Card>

            <div class="lg:col-span-2">
                <Card title="Riwayat Mutasi Stok">
                    <form onsubmit={cari} class="mb-3 flex items-center gap-2">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <Search size={15} />
                            </span>
                            <input
                                type="search"
                                bind:value={q}
                                placeholder="Cari produk / SKU"
                                class="w-60 rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-emerald-500"
                            />
                        </div>
                        <button type="submit" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Cari</button>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="py-2 pr-3">Waktu</th>
                                    <th class="py-2 pr-3">Produk</th>
                                    <th class="py-2 pr-3 text-right">Perubahan</th>
                                    <th class="py-2 pr-3">Alasan</th>
                                    <th class="py-2">User</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each rows as m (m.id)}
                                    <tr class="border-b border-slate-100">
                                        <td class="py-2 pr-3 whitespace-nowrap text-slate-500">{m.tanggal}</td>
                                        <td class="py-2 pr-3">
                                            <div class="font-medium text-slate-800">{m.produk}</div>
                                            <div class="text-xs text-slate-400">{m.sku}</div>
                                        </td>
                                        <td class="py-2 pr-3 text-right font-semibold whitespace-nowrap {m.stok > 0 ? 'text-emerald-700' : 'text-rose-600'}">
                                            <span class="inline-flex items-center justify-end gap-1">
                                                {#if m.stok > 0}<ArrowDown size={13} />{:else}<ArrowUp size={13} />{/if}
                                                {m.stok > 0 ? '+' : ''}{m.stok}
                                            </span>
                                        </td>
                                        <td class="py-2 pr-3 text-slate-600">{m.alasan}</td>
                                        <td class="py-2 text-slate-600">{m.user}</td>
                                    </tr>
                                {:else}
                                    <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada mutasi stok</td></tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={mutasi} />
                </Card>
            </div>
        </div>
    </div>
</AppLayout>

<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../../layouts/AppLayout.svelte';
    import Card from '../../../components/Card.svelte';
    import ConfirmDialog from '../../../components/ConfirmDialog.svelte';
    import Pagination from '../../../components/Pagination.svelte';
    import { rupiah } from '../../../lib/format.js';
    import { Plus, Pencil, Trash2, Search, AlertTriangle, Tag } from '@lucide/svelte';

    let { data, filters = { q: '' } } = $props();

    let q = $state(filters.q ?? '');
    let deleteTarget = $state(null);
    let deleting = $state(false);

    const items = $derived(data?.data ?? []);

    function cari(event) {
        event.preventDefault();
        router.get('/gudang/produk', { q }, { preserveState: true, replace: true });
    }

    function confirmDelete() {
        if (!deleteTarget) return;
        deleting = true;
        router.delete('/gudang/produk/' + deleteTarget.id, {
            preserveScroll: true,
            onFinish: () => {
                deleting = false;
                deleteTarget = null;
            },
        });
    }
</script>

<AppLayout title="Produk">
    <Card title="Daftar Produk">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <Link
                href="/gudang/produk/create"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
            >
                <Plus size={16} /> Tambah Produk
            </Link>
            <form onsubmit={cari} class="flex items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <Search size={15} />
                    </span>
                    <input
                        type="search"
                        bind:value={q}
                        placeholder="Cari nama / SKU"
                        class="w-56 rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-emerald-500"
                    />
                </div>
                <button type="submit" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Cari</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="py-2.5 pr-3">No</th>
                        <th class="py-2.5 pr-3">Nama</th>
                        <th class="py-2.5 pr-3">SKU</th>
                        <th class="py-2.5 pr-3">Kategori</th>
                        <th class="py-2.5 pr-3 text-right">Harga Jual</th>
                        <th class="py-2.5 pr-3 text-right">Stok</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {#each items as item, i (item.id)}
                        <tr class="border-b border-slate-100 hover:bg-slate-50/60">
                            <td class="py-2.5 pr-3 text-slate-500">{(data.from ?? 1) + i}</td>
                            <td class="py-2.5 pr-3 font-medium text-slate-800">{item.nama}</td>
                            <td class="py-2.5 pr-3 text-slate-500">{item.sku}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{item.kategori}</td>
                            <td class="py-2.5 pr-3 text-right text-slate-700">{rupiah(item.harga_jual)}</td>
                            <td class="py-2.5 pr-3 text-right font-medium {item.stok_menipis ? 'text-amber-600' : item.stok <= 0 ? 'text-rose-600' : 'text-slate-700'}">
                                {#if item.stok_menipis}
                                    <span class="inline-flex items-center justify-end gap-1" title="Stok menipis (minimum {item.stok_minimum})">
                                        <AlertTriangle size={14} /> {item.stok} {item.satuan}
                                    </span>
                                {:else}
                                    {item.stok} {item.satuan}
                                {/if}
                            </td>
                            <td class="py-2.5 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <a
                                        href={'/struk/label/' + item.id}
                                        target="_blank"
                                        class="rounded-lg bg-emerald-100 p-2 text-emerald-700 transition hover:bg-emerald-200"
                                        aria-label="Cetak Label"
                                        title="Cetak label harga & barcode"
                                    >
                                        <Tag size={15} />
                                    </a>
                                    <Link href={'/gudang/produk/' + item.id + '/edit'} class="rounded-lg bg-amber-100 p-2 text-amber-700 transition hover:bg-amber-200" aria-label="Edit">
                                        <Pencil size={15} />
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-lg bg-rose-100 p-2 text-rose-700 transition hover:bg-rose-200"
                                        aria-label="Hapus"
                                        onclick={() => (deleteTarget = item)}
                                    >
                                        <Trash2 size={15} />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    {:else}
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data</td></tr>
                    {/each}
                </tbody>
            </table>
        </div>
        <Pagination paginator={data} />

        <ConfirmDialog
            open={!!deleteTarget}
            title="Hapus Produk"
            message={deleteTarget ? `Yakin ingin menghapus produk "${deleteTarget.nama}" (${deleteTarget.sku})? Produk yang pernah terjual akan di-soft-delete agar riwayat transaksi tetap utuh.` : ''}
            confirmLabel="Ya, Hapus"
            loading={deleting}
            onconfirm={confirmDelete}
            oncancel={() => (deleteTarget = null)}
        />
    </Card>
</AppLayout>


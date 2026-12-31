<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import ConfirmDialog from '../../components/ConfirmDialog.svelte';
    import Pagination from '../../components/Pagination.svelte';
    import { rupiah } from '../../lib/format.js';
    import { Plus, Pencil, Trash2, Search } from '@lucide/svelte';

    let { data = {}, filters = { q: '' } } = $props();

    let q = $state(filters.q ?? '');
    let deleteTarget = $state(null);
    let deleting = $state(false);

    const items = $derived(data?.data ?? []);

    function cari(event) {
        event.preventDefault();
        router.get('/voucher', { q }, { preserveState: true, replace: true });
    }

    function confirmDelete() {
        if (!deleteTarget) return;
        deleting = true;
        router.delete('/voucher/' + deleteTarget.id, {
            preserveScroll: true,
            onFinish: () => {
                deleting = false;
                deleteTarget = null;
            },
        });
    }

    const nilaiText = (v) => (v.tipe === 'persen' ? `${v.nilai}%` : rupiah(v.nilai));
</script>

<AppLayout title="Voucher">
    <Card title="Daftar Voucher Diskon">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <Link
                href="/voucher/create"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
            >
                <Plus size={16} /> Tambah Voucher
            </Link>
            <form onsubmit={cari} class="flex items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <Search size={15} />
                    </span>
                    <input
                        type="search"
                        bind:value={q}
                        placeholder="Cari kode voucher"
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
                        <th class="py-2.5 pr-3">Kode</th>
                        <th class="py-2.5 pr-3">Diskon</th>
                        <th class="py-2.5 pr-3 text-right">Minimal Belanja</th>
                        <th class="py-2.5 pr-3">Berlaku Sampai</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {#each items as item (item.id)}
                        <tr class="border-b border-slate-100 hover:bg-slate-50/60">
                            <td class="py-2.5 pr-3 font-mono font-semibold text-slate-800">{item.kode}</td>
                            <td class="py-2.5 pr-3 text-slate-700">{nilaiText(item)}</td>
                            <td class="py-2.5 pr-3 text-right text-slate-600">{rupiah(item.minimal_belanja)}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{item.berlaku_sampai ?? 'Selamanya'}</td>
                            <td class="py-2.5 pr-3">
                                {#if item.kadaluarsa}
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">Kadaluarsa</span>
                                {:else if item.aktif}
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Aktif</span>
                                {:else}
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                                {/if}
                            </td>
                            <td class="py-2.5 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <Link href={'/voucher/' + item.id + '/edit'} class="rounded-lg bg-amber-100 p-2 text-amber-700 transition hover:bg-amber-200" aria-label="Edit">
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
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Tidak ada data</td></tr>
                    {/each}
                </tbody>
            </table>
        </div>
        <Pagination paginator={data} />

        <ConfirmDialog
            open={!!deleteTarget}
            title="Hapus Voucher"
            message={deleteTarget ? `Yakin ingin menghapus voucher "${deleteTarget.kode}"?` : ''}
            confirmLabel="Ya, Hapus"
            loading={deleting}
            onconfirm={confirmDelete}
            oncancel={() => (deleteTarget = null)}
        />
    </Card>
</AppLayout>

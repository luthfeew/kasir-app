<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import ConfirmDialog from '../../components/ConfirmDialog.svelte';
    import { Plus, Pencil, Trash2 } from '@lucide/svelte';

    let { data = [] } = $props();

    let deleteTarget = $state(null);
    let deleting = $state(false);

    function confirmDelete() {
        if (!deleteTarget) return;
        deleting = true;
        router.delete('/karyawan/' + deleteTarget.id, {
            preserveScroll: true,
            onFinish: () => {
                deleting = false;
                deleteTarget = null;
            },
        });
    }
</script>

<AppLayout title="User">
    <Card title="Data User">
        <div class="mb-4">
            <Link
                href="/karyawan/create"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
            >
                <Plus size={16} /> Tambah User
            </Link>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="py-2.5 pr-3">No</th>
                        <th class="py-2.5 pr-3">Nama</th>
                        <th class="py-2.5 pr-3">Username</th>
                        <th class="py-2.5 pr-3">Alamat</th>
                        <th class="py-2.5 pr-3">No Telepon</th>
                        <th class="py-2.5 pr-3">Role</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {#each data as item, i (item.id)}
                        <tr class="border-b border-slate-100 hover:bg-slate-50/60">
                            <td class="py-2.5 pr-3 text-slate-500">{i + 1}</td>
                            <td class="py-2.5 pr-3 font-medium text-slate-800">{item.nama}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{item.username}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{item.alamat}</td>
                            <td class="py-2.5 pr-3 text-slate-600">{item.telepon}</td>
                            <td class="py-2.5 pr-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {item.role === 'admin'
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : item.role === 'manager'
                                      ? 'bg-violet-100 text-violet-700'
                                      : 'bg-sky-100 text-sky-700'}">
                                    {item.role === 'admin' ? 'Owner' : item.role === 'manager' ? 'Manager' : item.role}
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <Link href={'/karyawan/' + item.id + '/edit'} class="rounded-lg bg-amber-100 p-2 text-amber-700 transition hover:bg-amber-200" aria-label="Edit">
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

        <ConfirmDialog
            open={!!deleteTarget}
            title="Hapus User"
            message={deleteTarget ? `Yakin ingin menghapus user "${deleteTarget.nama}" (${deleteTarget.username})?` : ''}
            confirmLabel="Ya, Hapus"
            loading={deleting}
            onconfirm={confirmDelete}
            oncancel={() => (deleteTarget = null)}
        />
    </Card>
</AppLayout>

<script>
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Pagination from '../../components/Pagination.svelte';

    let { logs = null } = $props();

    const rows = $derived(logs?.data ?? []);
</script>

<AppLayout title="Audit Log">
    <Card title="Riwayat Aktivitas">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="py-2.5 pr-3">Waktu</th>
                        <th class="py-2.5 pr-3">User</th>
                        <th class="py-2.5 pr-3">Aksi</th>
                        <th class="py-2.5">Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    {#each rows as log (log.id)}
                        <tr class="border-b border-slate-100 align-top">
                            <td class="py-2.5 pr-3 whitespace-nowrap text-slate-500">{log.waktu}</td>
                            <td class="py-2.5 pr-3 whitespace-nowrap font-medium text-slate-700">{log.user}</td>
                            <td class="py-2.5 pr-3 whitespace-nowrap">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{log.aksi}</span>
                            </td>
                            <td class="py-2.5 text-slate-700">{log.deskripsi}</td>
                        </tr>
                    {:else}
                        <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada aktivitas tercatat</td></tr>
                    {/each}
                </tbody>
            </table>
        </div>
        <Pagination paginator={logs} />
    </Card>
</AppLayout>

<script>
    import { Link } from '@inertiajs/svelte';
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Input from '../../components/Input.svelte';
    import Button from '../../components/Button.svelte';

    let { pelanggan = null } = $props();
    const isEdit = $derived(!!pelanggan);

    const form = useForm({
        nama: pelanggan?.nama ?? '',
        alamat: pelanggan?.alamat ?? '',
        telepon: pelanggan?.telepon ?? '',
    });

    function submit(event) {
        event.preventDefault();
        if (isEdit) {
            form.put('/pelanggan/' + pelanggan.id);
        } else {
            form.post('/pelanggan');
        }
    }
</script>

<AppLayout title={isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan'}>
    <div class="mx-auto max-w-xl space-y-4">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <Link href="/pelanggan" class="hover:text-emerald-700">Pelanggan</Link>
            <span>/</span>
            <span class="text-slate-700">{isEdit ? 'Edit' : 'Tambah'}</span>
        </div>
        <Card title={isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan'}>
            <form onsubmit={submit} class="space-y-4">
                <Input name="nama" label="Nama" bind:value={form.nama} error={form.errors.nama} />
                <Input name="alamat" label="Alamat" bind:value={form.alamat} error={form.errors.alamat} />
                <Input name="telepon" label="No Telepon" bind:value={form.telepon} error={form.errors.telepon} />
                <div class="flex justify-end gap-2">
                    <Button type="submit" disabled={form.processing}>{isEdit ? 'Update' : 'Simpan'}</Button>
                    <Button type="button" variant="secondary" onclick={() => form.reset()}>Reset</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>



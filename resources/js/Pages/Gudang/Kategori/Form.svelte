<script>
    import { Link } from '@inertiajs/svelte';
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../../../layouts/AppLayout.svelte';
    import Card from '../../../components/Card.svelte';
    import Input from '../../../components/Input.svelte';
    import Button from '../../../components/Button.svelte';

    let { kategori = null } = $props();
    const isEdit = $derived(!!kategori);

    const form = useForm({
        nama: kategori?.nama ?? '',
        urutan: kategori?.urutan ?? '',
    });

    function submit(event) {
        event.preventDefault();
        if (isEdit) {
            form.put('/gudang/kategori/' + kategori.id);
        } else {
            form.post('/gudang/kategori');
        }
    }
</script>

<AppLayout title={isEdit ? 'Edit Kategori' : 'Tambah Kategori'}>
    <div class="mx-auto max-w-xl space-y-4">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <span>Gudang</span>
            <span>/</span>
            <Link href="/gudang/kategori" class="hover:text-emerald-700">Kategori</Link>
            <span>/</span>
            <span class="text-slate-700">{isEdit ? 'Edit' : 'Tambah'}</span>
        </div>

        <Card title={isEdit ? 'Edit Kategori' : 'Tambah Kategori'}>
            <form onsubmit={submit} class="space-y-4">
                <Input name="nama" label="Nama Kategori" bind:value={form.nama} error={form.errors.nama} />
                <Input type="number" name="urutan" label="Urutan" bind:value={form.urutan} error={form.errors.urutan} />
                <div class="flex justify-end gap-2">
                    <Button type="submit" disabled={form.processing}>{isEdit ? 'Update' : 'Simpan'}</Button>
                    <Button type="button" variant="secondary" onclick={() => form.reset()}>Reset</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>



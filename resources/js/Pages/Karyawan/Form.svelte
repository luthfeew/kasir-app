<script>
    import { Link, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Input from '../../components/Input.svelte';
    import Select from '../../components/Select.svelte';
    import Button from '../../components/Button.svelte';

    let { karyawan = null } = $props();
    const isEdit = $derived(!!karyawan);

    const form = useForm({
        nama: karyawan?.nama ?? '',
        alamat: karyawan?.alamat ?? '',
        telepon: karyawan?.telepon ?? '',
        username: karyawan?.username ?? '',
        password: '',
        role: karyawan?.role ?? 'kasir',
    });

    const roleOptions = [
        { value: 'kasir', label: 'Kasir' },
        { value: 'manager', label: 'Manager (Laporan & Penjualan)' },
        { value: 'admin', label: 'Owner (Admin)' },
    ];

    function submit(event) {
        event.preventDefault();
        if (isEdit) {
            form.put('/karyawan/' + karyawan.id);
        } else {
            form.post('/karyawan');
        }
    }
</script>

<AppLayout title={isEdit ? 'Edit User' : 'Tambah User'}>
    <div class="mx-auto max-w-xl space-y-4">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <Link href="/karyawan" class="hover:text-emerald-700">User</Link>
            <span>/</span>
            <span class="text-slate-700">{isEdit ? 'Edit' : 'Tambah'}</span>
        </div>
        <Card title={isEdit ? 'Edit User' : 'Tambah User'}>
            <form onsubmit={submit} class="space-y-4">
                <Input name="nama" label="Nama" bind:value={form.nama} error={form.errors.nama} />
                <Input name="alamat" label="Alamat" bind:value={form.alamat} error={form.errors.alamat} />
                <Input name="telepon" label="No Telepon" bind:value={form.telepon} error={form.errors.telepon} />
                <Input name="username" label="Username" bind:value={form.username} error={form.errors.username} />
                <Input
                    type="password"
                    name="password"
                    label={isEdit ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password'}
                    bind:value={form.password}
                    error={form.errors.password}
                />
                <Select name="role" label="Role" options={roleOptions} placeholder="Pilih role" bind:value={form.role} error={form.errors.role} />
                <div class="flex justify-end gap-2">
                    <Button type="submit" disabled={form.processing}>{isEdit ? 'Update' : 'Simpan'}</Button>
                    <Button variant="secondary" onclick={() => form.reset()}>Reset</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>

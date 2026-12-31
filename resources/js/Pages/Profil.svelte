<script>
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../layouts/AppLayout.svelte';
    import Card from '../components/Card.svelte';
    import Input from '../components/Input.svelte';
    import Button from '../components/Button.svelte';

    let { user } = $props();

    const form = useForm({
        password_lama: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event) {
        event.preventDefault();
        form.put('/profil/password', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }
</script>

<AppLayout title="Profil">
    <div class="mx-auto max-w-2xl space-y-5">
        <Card title="Informasi Akun">
            <div class="grid grid-cols-1 gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2">
                <div><span class="text-slate-500">Nama:</span> <span class="font-medium text-slate-800">{user.nama}</span></div>
                <div><span class="text-slate-500">Username:</span> <span class="font-medium text-slate-800">{user.username}</span></div>
                <div><span class="text-slate-500">Role:</span> <span class="font-medium text-slate-800">{user.role === 'admin' ? 'Owner' : user.role === 'manager' ? 'Manager' : 'Kasir'}</span></div>
                <div><span class="text-slate-500">Telepon:</span> <span class="font-medium text-slate-800">{user.telepon ?? '-'}</span></div>
                <div class="sm:col-span-2"><span class="text-slate-500">Alamat:</span> <span class="font-medium text-slate-800">{user.alamat ?? '-'}</span></div>
            </div>
        </Card>

        <Card title="Ganti Password">
            <form onsubmit={submit} class="space-y-4">
                <Input
                    type="password"
                    name="password_lama"
                    label="Password Lama"
                    bind:value={form.password_lama}
                    error={form.errors.password_lama}
                />
                <Input
                    type="password"
                    name="password"
                    label="Password Baru (min. 8 karakter)"
                    bind:value={form.password}
                    error={form.errors.password}
                />
                <Input
                    type="password"
                    name="password_confirmation"
                    label="Konfirmasi Password Baru"
                    bind:value={form.password_confirmation}
                />
                <div class="flex justify-end">
                    <Button type="submit" disabled={form.processing}>
                        {form.processing ? 'Menyimpan...' : 'Simpan Password'}
                    </Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>

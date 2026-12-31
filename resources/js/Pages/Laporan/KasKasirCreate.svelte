<script>
    import { Link } from '@inertiajs/svelte';
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Input from '../../components/Input.svelte';
    import Button from '../../components/Button.svelte';

    const form = useForm({
        nama_transaksi: '',
        catatan: '',
        nominal: '',
        jenis: 'masuk',
    });

    function submit(event) {
        event.preventDefault();
        form.post('/laporan/kas_kasir/create');
    }
</script>

<AppLayout title="Tambah Transaksi Kas">
    <div class="mx-auto max-w-xl space-y-4">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <Link href="/laporan/kas_kasir" class="hover:text-emerald-700">Kas Kasir</Link>
            <span>/</span>
            <span class="text-slate-700">Tambah</span>
        </div>
        <Card title="Tambah Transaksi Kas Kasir">
            <form onsubmit={submit} class="space-y-4">
                <Input name="nama_transaksi" label="Nama Transaksi" bind:value={form.nama_transaksi} error={form.errors.nama_transaksi} />
                <Input name="catatan" label="Catatan" bind:value={form.catatan} error={form.errors.catatan} />
                <Input type="number" name="nominal" label="Nominal" min="1" bind:value={form.nominal} error={form.errors.nominal} />

                <div>
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Jenis Transaksi</span>
                    <div class="flex gap-4 text-sm text-slate-700">
                        <label class="flex items-center gap-2">
                            <input type="radio" name="jenis" value="masuk" bind:group={form.jenis} class="accent-emerald-600" />
                            Uang Masuk
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="jenis" value="keluar" bind:group={form.jenis} class="accent-amber-600" />
                            Uang Keluar
                        </label>
                    </div>
                    {#if form.errors.jenis}
                        <span class="mt-1 block text-xs text-rose-600">{form.errors.jenis}</span>
                    {/if}
                </div>

                <div class="flex justify-end gap-2">
                    <Button type="submit" disabled={form.processing}>Simpan</Button>
                    <Button type="button" variant="secondary" onclick={() => form.reset()}>Reset</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>



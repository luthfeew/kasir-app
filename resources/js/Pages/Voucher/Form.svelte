<script>
    import { Link, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../layouts/AppLayout.svelte';
    import Card from '../../components/Card.svelte';
    import Input from '../../components/Input.svelte';
    import Select from '../../components/Select.svelte';
    import Button from '../../components/Button.svelte';

    let { voucher = null } = $props();
    const isEdit = $derived(!!voucher);

    const form = useForm({
        kode: voucher?.kode ?? '',
        tipe: voucher?.tipe ?? 'persen',
        nilai: voucher?.nilai ?? '',
        minimal_belanja: voucher?.minimal_belanja ?? 0,
        aktif: voucher?.aktif ?? true,
        berlaku_sampai: voucher?.berlaku_sampai ?? '',
    });

    const tipeOptions = [
        { value: 'persen', label: 'Persen (%)' },
        { value: 'nominal', label: 'Nominal (Rp)' },
    ];

    function submit(event) {
        event.preventDefault();
        if (isEdit) {
            form.put('/voucher/' + voucher.id);
        } else {
            form.post('/voucher');
        }
    }
</script>

<AppLayout title={isEdit ? 'Edit Voucher' : 'Tambah Voucher'}>
    <div class="mx-auto max-w-xl space-y-4">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <Link href="/voucher" class="hover:text-emerald-700">Voucher</Link>
            <span>/</span>
            <span class="text-slate-700">{isEdit ? 'Edit' : 'Tambah'}</span>
        </div>
        <Card title={isEdit ? 'Edit Voucher' : 'Tambah Voucher'}>
            <form onsubmit={submit} class="space-y-4">
                <Input name="kode" label="Kode Voucher (unik, huruf besar)" bind:value={form.kode} error={form.errors.kode} />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Select name="tipe" label="Tipe Diskon" options={tipeOptions} bind:value={form.tipe} error={form.errors.tipe} placeholder="Pilih tipe" />
                    <Input type="number" name="nilai" label={form.tipe === 'persen' ? 'Nilai (%)' : 'Nilai (Rp)'} min="1" bind:value={form.nilai} error={form.errors.nilai} />
                </div>
                <Input type="number" name="minimal_belanja" label="Minimal Belanja (Rp)" min="0" bind:value={form.minimal_belanja} error={form.errors.minimal_belanja} />
                <Input type="date" name="berlaku_sampai" label="Berlaku Sampai (kosongkan = selamanya)" bind:value={form.berlaku_sampai} error={form.errors.berlaku_sampai} />
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" bind:checked={form.aktif} class="accent-emerald-600" /> Voucher aktif
                </label>
                <div class="flex justify-end gap-2">
                    <Button type="submit" loading={form.processing}>{isEdit ? 'Update' : 'Simpan'}</Button>
                    <Button variant="secondary" onclick={() => form.reset()} disabled={form.processing}>Reset</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>

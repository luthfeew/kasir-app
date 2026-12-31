<script>
    import { Link } from '@inertiajs/svelte';
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../../../layouts/AppLayout.svelte';
    import Card from '../../../components/Card.svelte';
    import Input from '../../../components/Input.svelte';
    import Select from '../../../components/Select.svelte';
    import Button from '../../../components/Button.svelte';
    import { Plus, Trash2 } from '@lucide/svelte';

    let { kategori = [], produk = null } = $props();

    const isEdit = $derived(!!produk);

    const form = useForm({
        nama: produk?.nama ?? '',
        sku: produk?.sku ?? '',
        produk_kategori_id: produk?.produk_kategori_id ? String(produk.produk_kategori_id) : '',
        stok: produk?.stok ?? '',
        stok_minimum: produk?.stok_minimum ?? '',
        harga_beli: produk?.harga_beli ?? '',
        harga_jual: produk?.harga_jual ?? '',
        harga_pelanggan: produk?.harga_pelanggan ?? '',
        satuan: produk?.satuan ?? '',
        minimal: produk?.grosir?.length ? produk.grosir.map((g) => g.minimal) : [''],
        grosir: produk?.grosir?.length ? produk.grosir.map((g) => g.harga_grosir) : [''],
    });

    const kategoriOptions = $derived(
        kategori.map((k) => ({ value: String(k.id), label: k.nama })),
    );

    function addGrosir() {
        form.minimal = [...form.minimal, ''];
        form.grosir = [...form.grosir, ''];
    }

    function removeGrosir(index) {
        form.minimal = form.minimal.filter((_, i) => i !== index);
        form.grosir = form.grosir.filter((_, i) => i !== index);
    }

    function submit(event) {
        event.preventDefault();
        if (isEdit) {
            form.put('/gudang/produk/' + produk.id);
        } else {
            form.post('/gudang/produk');
        }
    }
</script>

<AppLayout title={isEdit ? 'Edit Produk' : 'Tambah Produk'}>
    <div class="mx-auto max-w-4xl space-y-4">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <span>Gudang</span>
            <span>/</span>
            <Link href="/gudang/produk" class="hover:text-emerald-700">Produk</Link>
            <span>/</span>
            <span class="text-slate-700">{isEdit ? 'Edit' : 'Tambah'}</span>
        </div>

        <Card title={isEdit ? 'Edit Produk' : 'Tambah Produk'}>
            <form onsubmit={submit} class="space-y-6">
                <div>
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-emerald-700">Detail Produk</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input name="nama" label="Nama Produk" bind:value={form.nama} error={form.errors.nama} />
                        <Select
                            name="produk_kategori_id"
                            label="Kategori"
                            options={kategoriOptions}
                            bind:value={form.produk_kategori_id}
                            error={form.errors.produk_kategori_id}
                        />
                        <Input name="sku" label="Nomor SKU" bind:value={form.sku} error={form.errors.sku} />
                        <Input type="number" name="stok" label="Stok" min="0" bind:value={form.stok} error={form.errors.stok} />
                        <Input type="number" name="stok_minimum" label="Stok Minimum (peringatan stok menipis)" min="0" bind:value={form.stok_minimum} error={form.errors.stok_minimum} />
                        <Input type="number" name="harga_beli" label="Harga Beli (Rp)" min="1" bind:value={form.harga_beli} error={form.errors.harga_beli} />
                        <Input type="number" name="harga_jual" label="Harga Jual (Rp)" min="1" bind:value={form.harga_jual} error={form.errors.harga_jual} />
                        <Input name="satuan" label="Satuan" bind:value={form.satuan} error={form.errors.satuan} />
                    </div>
                </div>

                <div>
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-emerald-700">Harga Pelanggan & Grosir (opsional)</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            type="number"
                            name="harga_pelanggan"
                            label="Harga Pelanggan (Rp)"
                            min="1"
                            bind:value={form.harga_pelanggan}
                            error={form.errors.harga_pelanggan}
                        />
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="py-2 pr-3">Minimal Pembelian</th>
                                    <th class="py-2 pr-3">Harga Grosir (Rp)</th>
                                    <th class="py-2 w-12"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each form.minimal as _, i}
                                    <tr>
                                        <td class="py-2 pr-3">
                                            <input
                                                type="number"
                                                min="1"
                                                placeholder="QTY"
                                                bind:value={form.minimal[i]}
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500"
                                            />
                                            {#if form.errors[`minimal.${i}`]}
                                                <span class="mt-1 block text-xs text-rose-600">{form.errors[`minimal.${i}`]}</span>
                                            {/if}
                                        </td>
                                        <td class="py-2 pr-3">
                                            <input
                                                type="number"
                                                min="1"
                                                placeholder="Masukkan Harga"
                                                bind:value={form.grosir[i]}
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500"
                                            />
                                            {#if form.errors[`grosir.${i}`]}
                                                <span class="mt-1 block text-xs text-rose-600">{form.errors[`grosir.${i}`]}</span>
                                            {/if}
                                        </td>
                                        <td class="py-2 text-right">
                                            <button type="button" class="rounded-lg bg-rose-100 p-2 text-rose-700 hover:bg-rose-200" onclick={() => removeGrosir(i)} aria-label="Hapus grosir">
                                                <Trash2 size={15} />
                                            </button>
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                    <Button type="button" variant="secondary" class="mt-2" onclick={addGrosir}>
                        <Plus size={15} /> Tambah Harga Grosir
                    </Button>
                </div>

                <div class="flex justify-end gap-2">
                    <Button type="submit" loading={form.processing}>{isEdit ? 'Update' : 'Simpan'}</Button>
                    <Button variant="secondary" onclick={() => form.reset()} disabled={form.processing}>Reset</Button>
                </div>
            </form>
        </Card>
    </div>
</AppLayout>



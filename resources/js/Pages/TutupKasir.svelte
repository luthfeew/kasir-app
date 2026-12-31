<script>
    import { useForm, router } from '@inertiajs/svelte';
    import AppLayout from '../layouts/AppLayout.svelte';
    import Card from '../components/Card.svelte';
    import Input from '../components/Input.svelte';
    import Button from '../components/Button.svelte';
    import { rupiah } from '../lib/format.js';
    import { Plus, ArrowDown, ArrowUp } from '@lucide/svelte';

    let {
        sesi,
        ringkasan,
        kasMasuk = 0,
        kasKeluar = 0,
        kasList = [],
        saldoAkhir = 0,
    } = $props();

    let editing = $state(null);
    let editForm = $state({ nama_transaksi: '', nominal: '', jenis: 'keluar', catatan: '' });
    let editError = $state('');
    let editBusy = $state(false);

    function mulaiEdit(k) {
        editing = k.id;
        editForm = { nama_transaksi: k.nama_transaksi, nominal: k.nominal, jenis: k.jenis, catatan: k.catatan ?? '' };
        editError = '';
    }

    function simpanEdit(id) {
        editBusy = true;
        editError = '';
        router.put(
            '/kas/' + id,
            {
                nama_transaksi: editForm.nama_transaksi,
                nominal: editForm.nominal,
                jenis: editForm.jenis,
                catatan: editForm.catatan,
            },
            {
                preserveScroll: true,
                onSuccess: () => (editing = null),
                onError: (errors) => (editError = Object.values(errors)[0] || 'Gagal menyimpan kas.'),
                onFinish: () => (editBusy = false),
            },
        );
    }

    function hapusKas(id) {
        if (!confirm('Hapus transaksi kas ini?')) return;
        router.delete('/kas/' + id, { preserveScroll: true });
    }

    const form = useForm({ saldo_akhir: '' });
    const kasForm = useForm({
        nama_transaksi: '',
        nominal: '',
        jenis: 'keluar',
        catatan: '',
    });

    function submit(event) {
        event.preventDefault();
        form.post('/tutup_kasir');
    }

    function submitKas(event) {
        event.preventDefault();
        kasForm.post('/kas', {
            preserveScroll: true,
            onSuccess: () => kasForm.reset('nama_transaksi', 'nominal', 'catatan'),
        });
    }

    const selisih = $derived((Number(form.saldo_akhir) || 0) - saldoAkhir);

    const ringkasanItems = $derived([
        { label: 'Total Penjualan', value: ringkasan.totalPenjualan },
        { label: 'Terima Pembayaran (kas masuk dari penjualan)', value: ringkasan.terimaPembayaran },
        { label: 'Pelunasan Hutang', value: ringkasan.sumPelunasan ?? 0 },
        { label: 'Hutang Baru', value: ringkasan.sumHutang },
        { label: 'Refund', value: ringkasan.sumRefund },
        { label: 'Kas Masuk (termasuk modal)', value: kasMasuk },
        { label: 'Kas Keluar', value: kasKeluar },
        { label: 'Total Transaksi', value: ringkasan.totalTransaksi, raw: true },
        { label: 'Transaksi Hutang', value: ringkasan.totalTransaksiHutang, raw: true },
    ]);
</script>

<AppLayout title="Tutup Kasir">
    <div class="mx-auto max-w-4xl space-y-5">
        <Card title="Tutup Kasir">
            <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Kasir</div>
                    <div class="mt-1 font-semibold text-slate-800">Sesi #{sesi.id}</div>
                    <div class="text-sm text-slate-600">Mulai: {sesi.waktu_mulai}</div>
                    <div class="text-sm text-slate-600">Modal awal: {rupiah(sesi.saldo_awal)}</div>
                </div>
                <div class="rounded-xl bg-emerald-50 p-4">
                    <div class="text-xs font-medium uppercase tracking-wide text-emerald-700">Saldo Akhir Sistem</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-800">{rupiah(saldoAkhir)}</div>
                </div>
            </div>

            <div class="mb-5 divide-y divide-slate-100 rounded-xl border border-slate-200">
                {#each ringkasanItems as item}
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-slate-600">{item.label}</span>
                        <span class="font-medium text-slate-800">
                            {item.raw ? item.value : rupiah(item.value)}
                        </span>
                    </div>
                {/each}
            </div>

            <form onsubmit={submit} class="space-y-4">
                <Input
                    type="number"
                    name="saldo_akhir"
                    label="Saldo Akhir Aktual (uang di laci)"
                    min="0"
                    bind:value={form.saldo_akhir}
                    error={form.errors.saldo_akhir}
                />
                {#if form.saldo_akhir !== ''}
                    <div
                        class="rounded-xl border px-4 py-3 text-sm font-medium {selisih === 0
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            : selisih > 0
                              ? 'border-sky-200 bg-sky-50 text-sky-700'
                              : 'border-rose-200 bg-rose-50 text-rose-700'}"
                    >
                        Selisih: {rupiah(selisih)}
                        <span class="ml-1 text-xs font-normal">
                            {selisih === 0 ? '(pas)' : selisih > 0 ? '(uang lebih)' : '(uang kurang)'}
                        </span>
                    </div>
                {/if}
                <div class="flex gap-2">
                    <Button type="submit" disabled={form.processing}>Simpan & Tutup Kasir</Button>
                    <Button variant="secondary" onclick={() => form.reset()}>Reset</Button>
                </div>
            </form>
        </Card>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <Card title="Catat Kas Masuk / Keluar">
                <form onsubmit={submitKas} class="space-y-3">
                    <Input
                        name="nama_transaksi"
                        label="Nama Transaksi"
                        bind:value={kasForm.nama_transaksi}
                        error={kasForm.errors.nama_transaksi}
                    />
                    <Input
                        type="number"
                        name="nominal"
                        label="Nominal (Rp)"
                        min="1"
                        bind:value={kasForm.nominal}
                        error={kasForm.errors.nominal}
                    />
                    <div>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Jenis</span>
                        <div class="flex gap-4 text-sm text-slate-700">
                            <label class="flex items-center gap-2">
                                <input type="radio" value="masuk" bind:group={kasForm.jenis} class="accent-emerald-600" /> Uang Masuk
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" value="keluar" bind:group={kasForm.jenis} class="accent-amber-600" /> Uang Keluar
                            </label>
                        </div>
                    </div>
                    <Input
                        name="catatan"
                        label="Catatan (opsional)"
                        bind:value={kasForm.catatan}
                        error={kasForm.errors.catatan}
                    />
                    <Button type="submit" disabled={kasForm.processing}>
                        <Plus size={16} /> Simpan Kas
                    </Button>
                </form>
            </Card>

            <Card title="Mutasi Kas Sesi Ini">
                <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                    {#each kasList as k (k.id)}
                        <div class="py-2.5 text-sm">
                            {#if editing === k.id}
                                <div class="space-y-2 rounded-xl bg-slate-50 p-3">
                                    <input bind:value={editForm.nama_transaksi} class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm" placeholder="Nama transaksi" />
                                    <div class="flex gap-2">
                                        <input type="number" min="1" bind:value={editForm.nominal} class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm" placeholder="Nominal" />
                                        <select bind:value={editForm.jenis} class="w-1/2 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                            <option value="keluar">Keluar</option>
                                            <option value="masuk">Masuk</option>
                                        </select>
                                    </div>
                                    <input bind:value={editForm.catatan} class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm" placeholder="Catatan (opsional)" />
                                    {#if editError}<p class="text-xs text-rose-600">{editError}</p>{/if}
                                    <div class="flex justify-end gap-2">
                                        <Button variant="secondary" onclick={() => (editing = null)}>Batal</Button>
                                        <Button loading={editBusy} onclick={() => simpanEdit(k.id)}>Simpan</Button>
                                    </div>
                                </div>
                            {:else}
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-slate-800">{k.nama_transaksi}</div>
                                        <div class="text-xs text-slate-500">
                                            {k.created_at}{#if k.catatan} · {k.catatan}{/if}
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <span class="flex items-center gap-1.5 font-medium {k.jenis === 'masuk' ? 'text-emerald-700' : 'text-rose-600'}">
                                            {#if k.jenis === 'masuk'}<ArrowDown size={14} />{:else}<ArrowUp size={14} />{/if}
                                            {rupiah(k.nominal)}
                                        </span>
                                        <button type="button" class="rounded-lg bg-amber-100 px-2 py-1 text-xs font-medium text-amber-700 hover:bg-amber-200" onclick={() => mulaiEdit(k)}>Edit</button>
                                        <button type="button" class="rounded-lg bg-rose-100 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-200" onclick={() => hapusKas(k.id)}>Hapus</button>
                                    </div>
                                </div>
                            {/if}
                        </div>
                    {:else}
                        <p class="py-6 text-center text-sm text-slate-400">Belum ada mutasi kas di sesi ini</p>
                    {/each}
                </div>
            </Card>
        </div>
    </div>
</AppLayout>

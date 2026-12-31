<script>
    import { router, Link, useForm, page } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import AppLayout from '../layouts/AppLayout.svelte';
    import Card from '../components/Card.svelte';
    import Button from '../components/Button.svelte';
    import { rupiah } from '../lib/format.js';
    import { Search, Trash2, Check, X, LoaderCircle, UserPlus, Plus } from '@lucide/svelte';

    let {
        transaksi,
        produk = [],
        voucherList = [],
        pelanggan = [],
        kategori = [],
        transaksiPending = [],
        transaksiHutang = [],
    } = $props();

    let search = $state('');
    let kategoriId = $state('');
    let namaPembeli = $state(transaksi.nama_pembeli ?? '');
    let pelangganId = $state(transaksi.pelanggan_id ? String(transaksi.pelanggan_id) : '');
    let checkoutOpen = $state(false);
    let confirmCancel = $state(false);
    let alasanBatal = $state('');
    let batalError = $state('');
    let busy = $state(false);
    let searchEl = $state(null);
    let produkList = $state(produk ?? []);
    let loadingProduk = $state(false);
    let quickPelangganOpen = $state(false);
    let diskonOpen = $state(false);
    let diskonPersen = $state('');
    let kodeVoucher = $state('');
    let diskonError = $state('');
    let pelangganCari = $state('');
    let itemError = $state('');

    // Split payment: setiap baris { metode, nominal }
    let payments = $state([{ metode: 'tunai', nominal: '' }]);
    let bayarError = $state('');
    let paying = $state(false);

    const quickForm = useForm({ nama: '', alamat: '', telepon: '' });

    $effect(() => {
        if (searchEl) searchEl.focus();
    });

    // Pencarian produk server-side (debounce). Daftar awal sudah dikirim dari server;
    // fetch hanya dilakukan saat user mengetik / mengganti kategori agar tidak ada
    // request otomatis yang bertabrakan dengan aksi submit (session flash).
    let lewatiFetchAwal = true;
    $effect(() => {
        const q = search;
        const kategoriParam = kategoriId;
        if (lewatiFetchAwal) {
            lewatiFetchAwal = false;
            return;
        }
        const transaksiId = untrack(() => transaksi.id);
        const timer = setTimeout(() => loadProduk(q, transaksiId, kategoriParam), 200);
        return () => clearTimeout(timer);
    });

    // Auto pilih pelanggan yang baru ditambahkan dari modal.
    let lastPelangganBaru = null;
    $effect(() => {
        const id = page.props.flash?.pelanggan_baru_id;
        if (id && id !== lastPelangganBaru) {
            lastPelangganBaru = id;
            pelangganId = String(id);
            simpanPembeli();
        }
    });

    async function loadProduk(q = '', transaksiId = transaksi.id, kategoriParam = kategoriId) {
        loadingProduk = true;
        try {
            const qs = new URLSearchParams({ q });
            if (transaksiId) qs.set('transaksi_id', String(transaksiId));
            if (kategoriParam) qs.set('kategori_id', String(kategoriParam));
            const res = await fetch('/kasir/produk?' + qs.toString(), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (res.ok) {
                const json = await res.json();
                produkList = json.produk ?? [];
            }
        } catch {
            // error ditampilkan lewat flash saat aksi keranjang
        } finally {
            loadingProduk = false;
        }
    }

    // Stok di daftar produk sengaja statis (tidak dikurangi isi keranjang secara live).
    // Validasi stok tetap dilakukan server saat tambah item / bayar.
    const tagihan = $derived(Number(transaksi.total ?? 0));
    const nonTunaiTotal = $derived(
        payments.filter((p) => p.metode !== 'tunai').reduce((s, p) => s + (Number(p.nominal) || 0), 0),
    );
    const tunaiTotal = $derived(
        payments.filter((p) => p.metode === 'tunai').reduce((s, p) => s + (Number(p.nominal) || 0), 0),
    );
    const sisaSetelahNonTunai = $derived(Math.max(0, tagihan - nonTunaiTotal));
    const kembalian = $derived(Math.max(0, tunaiTotal - sisaSetelahNonTunai));
    const hutangBaru = $derived(Math.max(0, sisaSetelahNonTunai - tunaiTotal));
    const totalDibayar = $derived(nonTunaiTotal + tunaiTotal);
    const adaTunai = $derived(payments.some((p) => p.metode === 'tunai'));

    const pelangganTersaring = $derived(
        pelanggan.filter((p) => p.nama.toLowerCase().includes(pelangganCari.trim().toLowerCase())),
    );

    function handleKey(event) {
        if (event.key === 'Escape') {
            checkoutOpen = false;
            confirmCancel = false;
            quickPelangganOpen = false;
            diskonOpen = false;
        }
        const tag = event.target?.tagName?.toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select';
        if (event.key === '/' && !typing) {
            event.preventDefault();
            searchEl?.focus();
        }
        if (event.key === 'F2' && transaksi.items.length > 0 && !checkoutOpen) {
            event.preventDefault();
            bukaCheckout();
        }
    }

    function applyDiskon(event) {
        event.preventDefault();
        diskonError = '';
        router.post(
            '/kasir/diskon',
            { transaksi_id: transaksi.id, diskon_persen: diskonPersen || null, kode_voucher: kodeVoucher || null },
            {
                only: ['transaksi', 'flash'],
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    diskonOpen = false;
                    diskonPersen = '';
                    kodeVoucher = '';
                },
                onError: (errors) => {
                    diskonError = Object.values(errors)[0] || 'Diskon tidak valid.';
                },
            },
        );
    }

    function onEnter(event) {
        if (event.key !== 'Enter') return;
        const q = search.trim().toLowerCase();
        const exact = produkList.find(
            (p) => p.sku.toLowerCase() === q || p.nama.toLowerCase() === q,
        );
        const target = exact ?? (produkList.length === 1 ? produkList[0] : null);
        if (target) {
            event.preventDefault();
            if (target.stok > 0) kirimItem(target.id, 'tambah');
            search = '';
        }
    }

    function bukaCheckout() {
        payments = [{ metode: 'tunai', nominal: '' }];
        bayarError = '';
        checkoutOpen = true;
    }

    function ubahMetode(index, metode) {
        payments[index].metode = metode;
        if (metode !== 'tunai' && (!payments[index].nominal || Number(payments[index].nominal) <= 0)) {
            const lain = payments.reduce((s, p, i) => (i === index ? s : s + (Number(p.nominal) || 0)), 0);
            payments[index].nominal = String(Math.max(0, tagihan - lain));
        }
    }

    function tambahPembayaran() {
        const metodeAda = payments.map((p) => p.metode);
        payments = [...payments, { metode: metodeAda.includes('qris') ? 'transfer' : 'qris', nominal: '' }];
    }

    function hapusPembayaran(index) {
        if (payments.length <= 1) return;
        payments = payments.filter((_, i) => i !== index);
    }

    function pilihUangPas() {
        const idx = payments.findIndex((p) => p.metode === 'tunai');
        if (idx >= 0) payments[idx].nominal = String(Math.max(0, tagihan - nonTunaiTotal));
    }

    function tambahUangTunai(nominal) {
        const idx = payments.findIndex((p) => p.metode === 'tunai');
        if (idx >= 0) {
            payments[idx].nominal = String((Number(payments[idx].nominal) || 0) + nominal);
        }
    }

    const quickAmounts = $derived([
        { label: 'Uang Pas', action: pilihUangPas },
        { label: '10rb', action: () => tambahUangTunai(10000) },
        { label: '20rb', action: () => tambahUangTunai(20000) },
        { label: '50rb', action: () => tambahUangTunai(50000) },
        { label: '100rb', action: () => tambahUangTunai(100000) },
    ]);

    function kirimItem(produkId, aksi, jumlah = null) {
        itemError = '';
        router.post(
            '/kasir/item',
            { transaksi_id: transaksi.id, produk_id: produkId, aksi, jumlah },
            {
                only: ['transaksi', 'flash'],
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    busy = true;
                    itemError = '';
                },
                onError: (errors) => {
                    itemError = Object.values(errors)[0] || 'Stok produk tidak mencukupi.';
                },
                onFinish: () => {
                    busy = false;
                },
            },
        );
    }

    function hapusItem(produkId) {
        itemError = '';
        router.delete('/kasir/item/' + produkId, {
            data: { transaksi_id: transaksi.id },
            only: ['transaksi', 'flash'],
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => {
                itemError = Object.values(errors)[0] || 'Gagal menghapus item.';
            },
        });
    }

    function setJumlah(item, value, el) {
        const jumlah = Math.max(1, Number(value) || 1);
        if (jumlah === item.jumlah_beli) return;
        itemError = '';
        router.post(
            '/kasir/item',
            { transaksi_id: transaksi.id, produk_id: item.produk_id, aksi: 'set', jumlah },
            {
                only: ['transaksi', 'flash'],
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    itemError = Object.values(errors)[0] || 'Stok produk tidak mencukupi.';
                    if (el) el.value = item.jumlah_beli;
                },
            },
        );
    }

    function simpanPembeli() {
        router.post(
            '/kasir/pembeli',
            {
                transaksi_id: transaksi.id,
                nama_pembeli: namaPembeli,
                pelanggan_id: pelangganId ? Number(pelangganId) : null,
            },
            { only: ['transaksi', 'flash'], preserveScroll: true, preserveState: true },
        );
    }

    function submitQuickPelanggan(event) {
        event.preventDefault();
        quickForm.post('/kasir/pelanggan-baru', {
            only: ['transaksi', 'pelanggan', 'flash'],
            preserveScroll: true,
            onSuccess: () => {
                quickForm.reset();
                quickPelangganOpen = false;
            },
        });
    }

    function simpanTransaksi() {
        router.post('/kasir/simpan/' + transaksi.id, {}, {
            only: ['transaksi', 'transaksiPending', 'transaksiHutang', 'flash'],
            preserveScroll: true,
            preserveState: true,
        });
    }

    function batalTransaksi() {
        batalError = '';
        router.post(
            '/kasir/hapus/' + transaksi.id,
            { alasan_batal: alasanBatal },
            {
                only: ['transaksi', 'transaksiPending', 'transaksiHutang', 'flash'],
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    confirmCancel = false;
                    alasanBatal = '';
                },
                onError: (errors) => {
                    batalError = Object.values(errors)[0] || 'Gagal membatalkan transaksi.';
                },
            },
        );
    }

    function submitBayar(event) {
        event.preventDefault();
        bayarError = '';

        if (nonTunaiTotal > tagihan) {
            bayarError = 'Pembayaran non-tunai melebihi total tagihan.';
            return;
        }
        if (nonTunaiTotal > 0 && !adaTunai && nonTunaiTotal !== tagihan) {
            bayarError = 'Pembayaran non-tunai harus sesuai total tagihan.';
            return;
        }
        if (totalDibayar <= 0) {
            bayarError = 'Nominal pembayaran wajib diisi.';
            return;
        }

        paying = true;
        router.post(
            '/kasir/bayar/' + transaksi.id,
            {
                pembayaran: payments.map((p) => ({ metode: p.metode, nominal: Number(p.nominal) || 0 })),
            },
            {
                preserveScroll: true,
                onStart: () => (paying = true),
                onSuccess: (inertiaPage) => {
                    checkoutOpen = false;
                    payments = [{ metode: 'tunai', nominal: '' }];
                    const newId = inertiaPage?.props?.transaksi?.id ?? transaksi.id;
                    loadProduk(search, newId, kategoriId);
                },
                onError: (errors) => {
                    bayarError = Object.values(errors)[0] || 'Gagal memproses pembayaran.';
                },
                onFinish: () => (paying = false),
            },
        );
    }
</script>

<svelte:window onkeydown={handleKey} />

<AppLayout title="Kasir">
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <!-- Cari Produk -->
        <div class="xl:col-span-4">
            <Card title="Cari Produk">
                <div class="relative mb-3">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <Search size={16} />
                    </span>
                    <input
                        type="search"
                        bind:this={searchEl}
                        bind:value={search}
                        onkeydown={onEnter}
                        placeholder="Nama produk atau SKU (Enter untuk tambah)"
                        class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-10 pr-9 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                    />
                    {#if loadingProduk}
                        <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
                            <LoaderCircle size={16} class="animate-spin" />
                        </span>
                    {/if}
                </div>
                <div class="mb-2 text-[11px] text-slate-400">
                    Tekan <kbd class="rounded bg-slate-100 px-1">/</kbd> untuk fokus pencarian, <kbd class="rounded bg-slate-100 px-1">Enter</kbd> untuk tambah, <kbd class="rounded bg-slate-100 px-1">F2</kbd> untuk bayar.
                </div>

                {#if kategori.length}
                    <div class="mb-3 flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            class="rounded-full px-2.5 py-1 text-xs font-medium transition {kategoriId === ''
                                ? 'bg-emerald-600 text-white'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}"
                            onclick={() => (kategoriId = '')}
                        >
                            Semua
                        </button>
                        {#each kategori as k (k.id)}
                            <button
                                type="button"
                                class="rounded-full px-2.5 py-1 text-xs font-medium transition {kategoriId === String(k.id)
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}"
                                onclick={() => (kategoriId = String(k.id))}
                            >
                                {k.nama}
                            </button>
                        {/each}
                    </div>
                {/if}

                <div class="max-h-[30rem] space-y-1.5 overflow-y-auto pr-1">
                    {#each produkList as p (p.id)}
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-100 px-3 py-2 text-left transition hover:border-emerald-200 hover:bg-emerald-50/50 disabled:cursor-not-allowed disabled:opacity-50"
                            onclick={() => kirimItem(p.id, 'tambah')}
                            disabled={busy || p.stok <= 0}
                        >
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-slate-800">{p.nama}</div>
                                <div class="text-xs text-slate-500">
                                    {p.sku} · stok {p.stok} {p.satuan}
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="text-sm font-semibold text-emerald-700">{rupiah(p.harga_jual)}</div>
                                <div class="text-xs text-slate-400">{p.stok > 0 ? '+ tambah' : 'habis'}</div>
                            </div>
                        </button>
                    {:else}
                        <p class="py-6 text-center text-sm text-slate-400">
                            {loadingProduk ? 'Memuat produk...' : 'Produk tidak ditemukan'}
                        </p>
                    {/each}
                </div>
            </Card>
        </div>

        <!-- Rincian Pesanan -->
        <div class="xl:col-span-8">
            <Card title="Rincian Pesanan">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-slate-800">#{transaksi.kode}</div>
                        <div class="text-xs text-slate-500">Kasir: {transaksi.kasir}</div>
                    </div>
                </div>

                {#if itemError}
                    <div class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                        {itemError}
                    </div>
                {/if}

                {#if !transaksi.pelanggan_id}
                    <div class="mb-3 flex flex-wrap items-end gap-2">
                        <label class="min-w-[12rem] flex-1">
                            <span class="mb-1 block text-xs font-medium text-slate-500">Nama Pembeli</span>
                            <input
                                type="text"
                                bind:value={namaPembeli}
                                class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                            />
                        </label>
                    </div>
                {/if}

                <div class="mb-4 flex flex-wrap items-end gap-2">
                    <label class="min-w-[12rem] flex-1">
                        <span class="mb-1 block text-xs font-medium text-slate-500">Pelanggan</span>
                        <input
                            type="search"
                            bind:value={pelangganCari}
                            placeholder="Cari pelanggan..."
                            class="mb-1 w-full rounded-lg border border-slate-200 px-3 py-1 text-xs outline-none focus:border-emerald-500"
                        />
                        <select
                            bind:value={pelangganId}
                            class="select-field select-field-sm w-full"
                        >
                            <option value="">- Tanpa Pelanggan -</option>
                            {#each pelangganTersaring as pel (pel.id)}
                                <option value={String(pel.id)}>{pel.nama}</option>
                            {/each}
                        </select>
                    </label>
                    <Button variant="secondary" onclick={simpanPembeli}>
                        <Check size={16} /> Terapkan
                    </Button>
                    <Button variant="ghost" onclick={() => (quickPelangganOpen = true)}>
                        <UserPlus size={16} /> Pelanggan Baru
                    </Button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="py-2 pr-3">No</th>
                                <th class="py-2 pr-3">Nama Produk</th>
                                <th class="py-2 pr-3">Harga Satuan</th>
                                <th class="py-2 pr-3">QTY</th>
                                <th class="py-2 text-right">Subtotal</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {#each transaksi.items as item, i (item.id)}
                                <tr class="border-b border-slate-100">
                                    <td class="py-2 pr-3 text-slate-500">{i + 1}</td>
                                    <td class="py-2 pr-3">
                                        <div class="font-medium text-slate-800">{item.nama}</div>
                                        <div class="text-xs text-slate-500">{item.satuan}</div>
                                    </td>
                                    <td class="py-2 pr-3 text-slate-600">{rupiah(item.harga_satuan)}</td>
                                    <td class="py-2 pr-3">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                class="flex h-7 w-7 items-center justify-center rounded-md bg-slate-100 text-slate-600 transition hover:bg-slate-200 disabled:opacity-40"
                                                onclick={() => kirimItem(item.produk_id, 'kurang')}
                                                disabled={item.jumlah_beli <= 1 || busy}
                                                aria-label="Kurangi qty"
                                            >
                                                −
                                            </button>
                                            <input
                                                type="number"
                                                min="1"
                                                value={item.jumlah_beli}
                                                onchange={(e) => setJumlah(item, e.currentTarget.value, e.currentTarget)}
                                                class="w-14 rounded-lg border border-slate-300 px-2 py-1 text-center text-sm outline-none focus:border-emerald-500"
                                            />
                                            <button
                                                type="button"
                                                class="flex h-7 w-7 items-center justify-center rounded-md bg-slate-100 text-slate-600 transition hover:bg-slate-200 disabled:opacity-40"
                                                onclick={() => kirimItem(item.produk_id, 'tambah')}
                                                disabled={busy}
                                                aria-label="Tambah qty"
                                            >
                                                +
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-2 text-right font-medium text-slate-800">{rupiah(item.harga_total)}</td>
                                    <td class="py-2 pl-2 text-right">
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-rose-500 transition hover:bg-rose-50"
                                            onclick={() => hapusItem(item.produk_id)}
                                            aria-label="Hapus item"
                                        >
                                            <Trash2 size={16} />
                                        </button>
                                    </td>
                                </tr>
                            {:else}
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-400">Belum ada produk dipilih</td>
                                </tr>
                            {/each}
                        </tbody>
                        <tfoot>
                            {#if transaksi.diskon > 0}
                                <tr class="text-sm">
                                    <td colspan="4" class="pt-2 text-right text-slate-500">Subtotal</td>
                                    <td class="pt-2 text-right text-slate-600">{rupiah(transaksi.subtotal)}</td>
                                    <td></td>
                                </tr>
                                <tr class="text-sm">
                                    <td colspan="4" class="text-right text-rose-600">
                                        Diskon{#if transaksi.kode_voucher} ({transaksi.kode_voucher}){:else if transaksi.diskon_persen} ({transaksi.diskon_persen}%){/if}
                                    </td>
                                    <td class="text-right text-rose-600">-{rupiah(transaksi.diskon)}</td>
                                    <td></td>
                                </tr>
                            {/if}
                            <tr class="border-t border-slate-200 text-base">
                                <td colspan="4" class="py-3 text-right font-semibold text-slate-600">Total</td>
                                <td class="py-3 text-right font-bold text-emerald-700">{rupiah(transaksi.total)}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
                    <Button variant="secondary" onclick={() => (diskonOpen = true)} disabled={transaksi.items.length === 0}>
                        Diskon / Voucher
                    </Button>
                    <Button onclick={bukaCheckout} disabled={transaksi.items.length === 0}>
                        Bayar
                    </Button>
                    <Button variant="secondary" onclick={simpanTransaksi} disabled={transaksi.items.length === 0}>
                        Simpan
                    </Button>
                    <Button variant="danger" onclick={() => (confirmCancel = true)}>
                        Batalkan
                    </Button>
                </div>
            </Card>
        </div>
    </div>

    <!-- Transaksi Pending -->
    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-2">
        <Card title="Transaksi Pending">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3">No Transaksi</th>
                            <th class="py-2 pr-3">Nama Pembeli</th>
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3 text-right">Total Tagihan</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each transaksiPending as item (item.id)}
                            <tr class="border-b border-slate-100">
                                <td class="py-2 pr-3 font-medium text-slate-800">{item.kode}</td>
                                <td class="py-2 pr-3 text-slate-600">{item.nama}</td>
                                <td class="py-2 pr-3 text-slate-500">{item.updated_at}</td>
                                <td class="py-2 pr-3 text-right font-medium text-slate-800">{rupiah(item.total)}</td>
                                <td class="py-2 text-right">
                                    <Link
                                        href={'/kasir/' + item.id}
                                        class="inline-flex items-center rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-medium text-white transition hover:bg-emerald-700"
                                    >
                                        Lanjutkan
                                    </Link>
                                </td>
                            </tr>
                        {:else}
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">Tidak ada data</td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>

        <Card title="Transaksi Hutang">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3">No Transaksi</th>
                            <th class="py-2 pr-3">Nama Pembeli</th>
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3 text-right">Sisa Hutang</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each transaksiHutang as item (item.id)}
                            <tr class="border-b border-slate-100">
                                <td class="py-2 pr-3 font-medium text-slate-800">{item.kode}</td>
                                <td class="py-2 pr-3 text-slate-600">{item.nama}</td>
                                <td class="py-2 pr-3 text-slate-500">{item.updated_at}</td>
                                <td class="py-2 pr-3 text-right font-medium text-rose-600">{rupiah(item.hutang)}</td>
                                <td class="py-2 text-right">
                                    <Link
                                        href={'/kasir/hutang/' + item.id}
                                        class="inline-flex items-center rounded-lg bg-amber-500 px-2.5 py-1.5 text-xs font-medium text-white transition hover:bg-amber-600"
                                    >
                                        Bayar Hutang
                                    </Link>
                                </td>
                            </tr>
                        {:else}
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">Tidak ada data</td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </Card>
    </div>

    <!-- Modal Bayar -->
    {#if checkoutOpen}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-800">Bayar Pesanan</h3>
                    <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" onclick={() => (checkoutOpen = false)} aria-label="Tutup">
                        <X size={18} />
                    </button>
                </div>
                <form onsubmit={submitBayar}>
                    <div class="max-h-[70vh] space-y-3 overflow-y-auto px-5 py-4 text-sm">
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                            <span class="text-slate-600">Total Tagihan</span>
                            <span class="text-lg font-bold text-slate-800">{rupiah(tagihan)}</span>
                        </div>

                        {#each payments as p, i}
                            <div class="rounded-xl border border-slate-200 p-3">
                                <div class="flex items-end gap-2">
                                    <label class="w-32 shrink-0">
                                        <span class="mb-1 block text-xs font-medium text-slate-500">Metode</span>
                                        <select
                                            value={p.metode}
                                            onchange={(e) => ubahMetode(i, e.currentTarget.value)}
                                            class="select-field select-field-sm w-full"
                                        >
                                            <option value="tunai">Tunai</option>
                                            <option value="qris">QRIS</option>
                                            <option value="transfer">Transfer</option>
                                        </select>
                                    </label>
                                    <label class="min-w-0 flex-1">
                                        <span class="mb-1 block text-xs font-medium text-slate-500">
                                            {p.metode === 'tunai' ? 'Uang Dibayar' : `Nominal ${p.metode === 'qris' ? 'QRIS' : 'Transfer'}`}
                                        </span>
                                        <input
                                            type="number"
                                            min="0"
                                            bind:value={payments[i].nominal}
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base font-semibold outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                                            placeholder="0"
                                        />
                                    </label>
                                    {#if payments.length > 1}
                                        <button
                                            type="button"
                                            class="mb-0.5 rounded-lg p-2 text-rose-500 hover:bg-rose-50"
                                            onclick={() => hapusPembayaran(i)}
                                            aria-label="Hapus metode pembayaran"
                                        >
                                            <Trash2 size={16} />
                                        </button>
                                    {/if}
                                </div>
                            </div>
                        {/each}

                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-200"
                            onclick={tambahPembayaran}
                        >
                            <Plus size={14} /> Tambah Metode Pembayaran (split)
                        </button>

                        {#if adaTunai}
                            <div class="flex flex-wrap gap-1.5">
                                {#each quickAmounts as qa}
                                    <button
                                        type="button"
                                        class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-200"
                                        onclick={qa.action}
                                    >
                                        {qa.label}
                                    </button>
                                {/each}
                            </div>
                        {/if}

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-emerald-50 px-4 py-3">
                                <div class="text-xs text-emerald-700">Kembalian</div>
                                <div class="font-semibold text-emerald-800">{rupiah(kembalian)}</div>
                            </div>
                            <div class="rounded-xl bg-rose-50 px-4 py-3">
                                <div class="text-xs text-rose-700">Hutang</div>
                                <div class="font-semibold text-rose-800">{rupiah(hutangBaru)}</div>
                            </div>
                        </div>
                        <div class="text-xs text-slate-500">
                            Total dibayar: <span class="font-medium text-slate-700">{rupiah(totalDibayar)}</span>
                            {#if nonTunaiTotal > 0} · Non-tunai: {rupiah(nonTunaiTotal)}{/if}
                        </div>
                        {#if bayarError}
                            <p class="text-xs text-rose-600">{bayarError}</p>
                        {/if}
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                        <Button variant="secondary" onclick={() => (checkoutOpen = false)}>Tutup</Button>
                        <Button type="submit" loading={paying} disabled={totalDibayar <= 0}>
                            {paying ? 'Memproses...' : 'Bayar'}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    {/if}

    <!-- Modal Pelanggan Baru -->
    {#if quickPelangganOpen}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-800">Tambah Pelanggan Baru</h3>
                    <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" onclick={() => (quickPelangganOpen = false)} aria-label="Tutup">
                        <X size={18} />
                    </button>
                </div>
                <form onsubmit={submitQuickPelanggan}>
                    <div class="space-y-3 px-5 py-4 text-sm">
                        <label class="block">
                            <span class="mb-1 block font-medium text-slate-700">Nama</span>
                            <input type="text" name="nama" bind:value={quickForm.nama} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500" />
                            {#if quickForm.errors.nama}<span class="mt-1 block text-xs text-rose-600">{quickForm.errors.nama}</span>{/if}
                        </label>
                        <label class="block">
                            <span class="mb-1 block font-medium text-slate-700">Alamat</span>
                            <input type="text" name="alamat" bind:value={quickForm.alamat} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500" />
                            {#if quickForm.errors.alamat}<span class="mt-1 block text-xs text-rose-600">{quickForm.errors.alamat}</span>{/if}
                        </label>
                        <label class="block">
                            <span class="mb-1 block font-medium text-slate-700">No Telepon</span>
                            <input type="text" name="telepon" bind:value={quickForm.telepon} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500" />
                            {#if quickForm.errors.telepon}<span class="mt-1 block text-xs text-rose-600">{quickForm.errors.telepon}</span>{/if}
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                        <Button variant="secondary" onclick={() => (quickPelangganOpen = false)}>Tutup</Button>
                        <Button type="submit" loading={quickForm.processing}>Simpan Pelanggan</Button>
                    </div>
                </form>
            </div>
        </div>
    {/if}

    <!-- Modal Diskon / Voucher -->
    {#if diskonOpen}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-800">Diskon / Voucher</h3>
                    <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" onclick={() => (diskonOpen = false)} aria-label="Tutup">
                        <X size={18} />
                    </button>
                </div>
                <form onsubmit={applyDiskon}>
                    <div class="space-y-4 px-5 py-4 text-sm">
                        <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 px-4 py-3">
                            <div>
                                <div class="text-xs text-slate-500">Subtotal</div>
                                <div class="font-semibold text-slate-800">{rupiah(transaksi.subtotal)}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-xs text-slate-500">Total Sekarang</div>
                                <div class="font-semibold text-emerald-700">{rupiah(transaksi.total)}</div>
                            </div>
                        </div>
                        <label class="block">
                            <span class="mb-1 block font-medium text-slate-700">Kode Voucher (opsional)</span>
                            <input
                                type="text"
                                name="kode_voucher"
                                bind:value={kodeVoucher}
                                list="voucher-list"
                                placeholder="Contoh: HEMAT10"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase outline-none focus:border-emerald-500"
                            />
                            <datalist id="voucher-list">
                                {#each voucherList as v (v.id)}
                                    <option value={v.kode}>{v.tipe === 'persen' ? `${v.nilai}%` : rupiah(v.nilai)} min {rupiah(v.minimal_belanja)}</option>
                                {/each}
                            </datalist>
                        </label>
                        <label class="block">
                            <span class="mb-1 block font-medium text-slate-700">Atau Diskon Manual (%)</span>
                            <input
                                type="number"
                                min="0"
                                max="100"
                                step="0.5"
                                bind:value={diskonPersen}
                                disabled={!!kodeVoucher}
                                placeholder="0"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500 disabled:bg-slate-100"
                            />
                            <span class="mt-1 block text-xs text-slate-400">Isi salah satu: kode voucher atau diskon persen. Kosongkan keduanya untuk menghapus diskon.</span>
                        </label>
                        {#if diskonError}
                            <p class="text-xs text-rose-600">{diskonError}</p>
                        {/if}
                    </div>
                    <div class="flex justify-between gap-2 border-t border-slate-100 px-5 py-4">
                        <Button
                            variant="ghost"
                            onclick={() => {
                                kodeVoucher = '';
                                diskonPersen = '';
                                applyDiskon(new Event('submit'));
                            }}
                        >
                            Hapus Diskon
                        </Button>
                        <div class="flex gap-2">
                            <Button variant="secondary" onclick={() => (diskonOpen = false)}>Tutup</Button>
                            <Button type="submit">Terapkan</Button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    {/if}

    <!-- Modal Batalkan -->
    {#if confirmCancel}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="font-semibold text-slate-800">Batalkan Pesanan</h3>
                <p class="mt-1 text-sm text-slate-600">Transaksi akan ditandai batal dan tidak dihitung di laporan.</p>
                <label class="mt-4 block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Alasan Pembatalan</span>
                    <textarea
                        rows="3"
                        bind:value={alasanBatal}
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                        placeholder="Contoh: pembeli membatalkan pesanan"
                    ></textarea>
                </label>
                {#if batalError}
                    <p class="mt-1 text-xs text-rose-600">{batalError}</p>
                {/if}
                <div class="mt-5 flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (confirmCancel = false)}>Tidak</Button>
                    <Button variant="danger" onclick={batalTransaksi} disabled={alasanBatal.trim().length < 3}>
                        Ya, Batalkan
                    </Button>
                </div>
            </div>
        </div>
    {/if}
</AppLayout>




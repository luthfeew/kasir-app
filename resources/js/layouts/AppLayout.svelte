<script>
    import { page, Link, router } from '@inertiajs/svelte';
    import {
        LayoutDashboard,
        ShoppingCart,
        ReceiptText,
        Warehouse,
        BarChart3,
        Users,
        UserRound,
        DoorOpen,
        DoorClosed,
        LogOut,
        Menu,
        X,
        ChevronDown,
        Settings,
        Ticket,
    } from '@lucide/svelte';
    import Flash from '../components/Flash.svelte';
    import PrinterAlert from '../components/PrinterAlert.svelte';

    let { title = 'Kasir SiMas', children } = $props();

    const user = $derived(page.props.auth?.user ?? null);
    const sesiAktif = $derived(page.props.sesiAktif ?? false);
    const path = $derived(page.url.split('?')[0]);
    const isAdmin = $derived(user?.role === 'admin');
    const canViewReports = $derived(user?.role === 'admin' || user?.role === 'manager');
    const badge = $derived(page.props.badge ?? { pending: 0, hutang: 0 });
    const roleLabel = $derived(user?.role === 'admin' ? 'Owner' : user?.role === 'manager' ? 'Manager' : 'Kasir');

    let sidebarOpen = $state(false);
    let openGroups = $state({ gudang: false, laporan: false });

    $effect(() => {
        sidebarOpen = false;
        openGroups = {
            gudang: path.startsWith('/gudang'),
            laporan: path.startsWith('/laporan'),
        };
    });

    const isActive = (href, exact = false) =>
        exact ? path === href : path === href || path.startsWith(href + '/');

    const linkClass = (active) =>
        `flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition ${
            active
                ? 'bg-emerald-500/15 text-emerald-300'
                : 'text-slate-300 hover:bg-white/5 hover:text-white'
        }`;

    function logout() {
        router.post('/logout');
    }

    function toggleGroup(name) {
        openGroups = { ...openGroups, [name]: !openGroups[name] };
    }
</script>

<svelte:head>
    <title>{title} - Kasir SiMas</title>
</svelte:head>

<div class="flex min-h-screen bg-slate-100">
    <!-- Sidebar -->
    <aside
        class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 transition-transform duration-200 lg:static lg:translate-x-0 {sidebarOpen
            ? 'translate-x-0'
            : '-translate-x-full'}"
    >
        <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
            <Link href="/" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 text-slate-900">
                    <ShoppingCart size={18} strokeWidth={2.4} />
                </span>
                <span class="text-base font-semibold text-white">Kasir SiMas</span>
            </Link>
            <button class="text-slate-400 lg:hidden" onclick={() => (sidebarOpen = false)} aria-label="Tutup menu">
                <X size={20} />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            <Link href="/" class={linkClass(path === '/')}>
                <LayoutDashboard size={18} /> Dashboard
            </Link>

            {#if sesiAktif}
                <Link href="/kasir" class={linkClass(isActive('/kasir'))}>
                    <span class="flex items-center gap-3"><ShoppingCart size={18} /> Kasir</span>
                    {#if badge.pending > 0}
                        <span class="ml-auto rounded-full bg-amber-400/20 px-2 py-0.5 text-[10px] font-semibold text-amber-300">{badge.pending} pending</span>
                    {/if}
                </Link>
            {/if}
            <Link href="/penjualan" class={linkClass(isActive('/penjualan'))}>
                <span class="flex items-center gap-3"><ReceiptText size={18} /> Penjualan</span>
                {#if badge.hutang > 0}
                    <span class="ml-auto rounded-full bg-rose-400/20 px-2 py-0.5 text-[10px] font-semibold text-rose-300">{badge.hutang} hutang</span>
                {/if}
            </Link>

            {#if isAdmin}
                <div>
                    <button
                        type="button"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white {openGroups.gudang
                            ? 'text-white'
                            : ''}"
                        onclick={() => toggleGroup('gudang')}
                    >
                        <span class="flex items-center gap-3"><Warehouse size={18} /> Gudang</span>
                        <ChevronDown size={16} class="transition {openGroups.gudang ? 'rotate-180' : ''}" />
                    </button>
                    {#if openGroups.gudang}
                        <div class="mt-1 space-y-1 pl-9">
                            <Link href="/gudang/produk" class={linkClass(isActive('/gudang/produk'))}>Produk</Link>
                            <Link href="/gudang/kategori" class={linkClass(isActive('/gudang/kategori'))}>Kategori</Link>
                            <Link href="/gudang/stok" class={linkClass(isActive('/gudang/stok'))}>Mutasi Stok</Link>
                        </div>
                    {/if}
                </div>

                <Link href="/pelanggan" class={linkClass(isActive('/pelanggan'))}>
                    <UserRound size={18} /> Pelanggan
                </Link>
                <Link href="/voucher" class={linkClass(isActive('/voucher'))}>
                    <Ticket size={18} /> Voucher
                </Link>
                <Link href="/karyawan" class={linkClass(isActive('/karyawan'))}>
                    <Users size={18} /> User
                </Link>
            {/if}

            {#if canViewReports}
                <div>
                    <button
                        type="button"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white {openGroups.laporan
                            ? 'text-white'
                            : ''}"
                        onclick={() => toggleGroup('laporan')}
                    >
                        <span class="flex items-center gap-3"><BarChart3 size={18} /> Laporan</span>
                        <ChevronDown size={16} class="transition {openGroups.laporan ? 'rotate-180' : ''}" />
                    </button>
                    {#if openGroups.laporan}
                        <div class="mt-1 space-y-1 pl-9">
                            <Link href="/laporan/ringkasan_penjualan" class={linkClass(isActive('/laporan/ringkasan_penjualan'))}>Ringkasan Penjualan</Link>
                            <Link href="/laporan/top_report" class={linkClass(isActive('/laporan/top_report'))}>Top Report</Link>
                            <Link href="/laporan/tutup_kasir" class={linkClass(isActive('/laporan/tutup_kasir'))}>Tutup Kasir</Link>
                            <Link href="/laporan/kas_kasir" class={linkClass(isActive('/laporan/kas_kasir'))}>Kas Kasir</Link>
                            <Link href="/laporan/hutang" class={linkClass(isActive('/laporan/hutang'))}>Hutang</Link>
                            {#if isAdmin}
                                <Link href="/laporan/audit" class={linkClass(isActive('/laporan/audit'))}>Audit Log</Link>
                            {/if}
                        </div>
                    {/if}
                </div>
            {/if}

            {#if isAdmin}
                <Link href="/pengaturan" class={linkClass(isActive('/pengaturan'))}>
                    <Settings size={18} /> Pengaturan Printer
                </Link>
            {/if}

            <div class="pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Lainnya</div>

            <Link href="/profil" class={linkClass(isActive('/profil'))}>
                <UserRound size={18} /> Profil & Password
            </Link>

            {#if sesiAktif}
                <Link href="/tutup_kasir" class={linkClass(isActive('/tutup_kasir'))}>
                    <DoorClosed size={18} /> Tutup Kasir
                </Link>
            {:else}
                <Link href="/buka_kasir" class={linkClass(isActive('/buka_kasir'))}>
                    <DoorOpen size={18} /> Buka Kasir
                </Link>
            {/if}

            <button
                type="button"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition hover:bg-rose-500/10 hover:text-rose-300"
                onclick={logout}
            >
                <LogOut size={18} /> Logout
            </button>
        </nav>
    </aside>

    {#if sidebarOpen}
        <button
            type="button"
            class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
            aria-label="Tutup sidebar"
            onclick={() => (sidebarOpen = false)}
        ></button>
    {/if}

    <!-- Main -->
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <div class="flex items-center gap-3">
                <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" onclick={() => (sidebarOpen = true)} aria-label="Buka menu">
                    <Menu size={20} />
                </button>
                <h1 class="truncate text-lg font-semibold text-slate-800">{title}</h1>
            </div>
            <div class="flex items-center gap-3">
                <Link href="/profil" class="hidden text-right sm:block">
                    <div class="text-sm font-medium text-slate-700 hover:text-emerald-700">{user?.nama}</div>
                    <div class="text-xs text-slate-500">{roleLabel}</div>
                </Link>
                <Link
                    href="/profil"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-200"
                >
                    {(user?.nama ?? '?').charAt(0).toUpperCase()}
                </Link>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            <Flash />
            <PrinterAlert />
            {@render children?.()}
        </main>
    </div>
</div>





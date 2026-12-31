<script>
    import { useForm } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { ShoppingCart, User, Lock, ArrowRight } from '@lucide/svelte';

    let { username = '' } = $props();
    let usernameEl = $state(null);

    onMount(() => usernameEl?.focus());

    // svelte-ignore state_referenced_locally
    const form = useForm({
        username,
        password: '',
        remember: false,
    });

    function submit(event) {
        event.preventDefault();
        form.post('/login', {
            onFinish: () => form.reset('password'),
        });
    }
</script>

<svelte:head>
    <title>Login - Kasir SiMas</title>
</svelte:head>

<div class="flex min-h-screen items-center justify-center bg-slate-950 p-4">
    <div class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-2xl">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500 text-slate-900">
                <ShoppingCart size={24} strokeWidth={2.4} />
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Kasir SiMas</h1>
            <p class="mt-1 text-sm text-slate-500">Masuk untuk memulai transaksi</p>
        </div>

        <form onsubmit={submit} class="space-y-4">
            <label class="block">
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Username</span>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <User size={16} />
                    </span>
                    <input
                        type="text"
                        name="username"
                        bind:this={usernameEl}
                        bind:value={form.username}
                        autocomplete="username"
                        class="w-full rounded-xl border bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 {form.errors
                            .username
                            ? 'border-rose-400'
                            : 'border-slate-300'}"
                        placeholder="Username"
                    />
                </div>
                {#if form.errors.username}
                    <span class="mt-1 block text-xs text-rose-600">{form.errors.username}</span>
                {/if}
            </label>

            <label class="block">
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Password</span>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <Lock size={16} />
                    </span>
                    <input
                        type="password"
                        name="password"
                        bind:value={form.password}
                        autocomplete="current-password"
                        class="w-full rounded-xl border bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 {form.errors
                            .password
                            ? 'border-rose-400'
                            : 'border-slate-300'}"
                        placeholder="Password"
                    />
                </div>
                {#if form.errors.password}
                    <span class="mt-1 block text-xs text-rose-600">{form.errors.password}</span>
                {/if}
            </label>

            <button
                type="submit"
                disabled={form.processing}
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
            >
                {form.processing ? 'Memproses...' : 'Login'}
                <ArrowRight size={16} />
            </button>

            <label class="flex items-center gap-2 text-xs text-slate-500">
                <input type="checkbox" bind:checked={form.remember} class="accent-emerald-600" />
                Ingat saya
            </label>
        </form>
    </div>
</div>



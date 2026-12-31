<script>
    import { page } from '@inertiajs/svelte';
    import { X } from '@lucide/svelte';

    let { flash = null } = $props();

    const current = $derived(flash ?? page.props.flash ?? {});
    const firstError = $derived(
        Object.values(page.props.errors ?? {}).flat().filter(Boolean)[0] ?? '',
    );
    const message = $derived(current.success || current.error || firstError);
    const isError = $derived(!current.success);
    let visible = $state(true);
    let lastMessage = $state('');

    $effect(() => {
        if (message && message !== lastMessage) {
            visible = true;
            lastMessage = message;
            const timer = setTimeout(() => (visible = false), 6000);
            return () => clearTimeout(timer);
        }
    });
</script>

{#if visible && message}
    <div
        class="mb-5 flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm {isError
            ? 'border-rose-200 bg-rose-50 text-rose-800'
            : 'border-emerald-200 bg-emerald-50 text-emerald-800'}"
        role="alert"
    >
        <span>{message}</span>
        <button type="button" class="opacity-60 transition hover:opacity-100" onclick={() => (visible = false)} aria-label="Tutup">
            <X size={16} />
        </button>
    </div>
{/if}


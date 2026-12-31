<script>
    import Button from './Button.svelte';
    import { X } from '@lucide/svelte';

    let {
        open = false,
        title = 'Konfirmasi',
        message = '',
        confirmLabel = 'Ya, Hapus',
        cancelLabel = 'Batal',
        variant = 'danger',
        loading = false,
        onconfirm = () => {},
        oncancel = () => {},
        children,
    } = $props();
</script>

{#if open}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <h3 class="font-semibold text-slate-800">{title}</h3>
                <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" onclick={oncancel} aria-label="Tutup">
                    <X size={18} />
                </button>
            </div>
            <p class="mt-2 text-sm text-slate-600">{message}</p>
            {@render children?.()}
            <div class="mt-5 flex justify-end gap-2">
                <Button variant="secondary" onclick={oncancel} disabled={loading}>{cancelLabel}</Button>
                <Button {variant} onclick={onconfirm} loading={loading}>{confirmLabel}</Button>
            </div>
        </div>
    </div>
{/if}

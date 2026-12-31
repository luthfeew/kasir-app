<script>
    import { LoaderCircle } from '@lucide/svelte';

    let {
        variant = 'primary',
        type = 'button',
        class: className = '',
        disabled = false,
        loading = false,
        children,
        ...rest
    } = $props();

    const styles = {
        primary: 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500/30 disabled:bg-emerald-300',
        secondary: 'bg-slate-100 text-slate-700 hover:bg-slate-200 focus:ring-slate-400/30',
        danger: 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-500/30',
        warning: 'bg-amber-500 text-white hover:bg-amber-600 focus:ring-amber-400/30',
        ghost: 'text-slate-600 hover:bg-slate-100 focus:ring-slate-300/30',
    };
</script>

<button
    {type}
    class="inline-flex items-center justify-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:opacity-70 {styles[
        variant
    ] ?? styles.primary} {className}"
    disabled={disabled || loading}
    {...rest}
>
    {#if loading}
        <LoaderCircle size={15} class="animate-spin" />
    {/if}
    {@render children?.()}
</button>

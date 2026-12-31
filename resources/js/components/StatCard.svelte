<script>
    let {
        title = '',
        text = '',
        tone = 'emerald',
        icon = null,
        children,
    } = $props();

    const tones = {
        emerald: 'bg-emerald-100 text-emerald-700',
        sky: 'bg-sky-100 text-sky-700',
        amber: 'bg-amber-100 text-amber-700',
        rose: 'bg-rose-100 text-rose-700',
        slate: 'bg-slate-100 text-slate-700',
    };
</script>

<div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    {#if icon}
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {tones[tone] ?? tones.emerald}">
            {@render icon()}
        </div>
    {/if}
    <div class="min-w-0">
        <div class="truncate text-xs font-medium uppercase tracking-wide text-slate-500">{title}</div>
        <div class="mt-0.5 truncate text-lg font-semibold text-slate-800">
            {#if children}
                {@render children()}
            {:else}
                {text}
            {/if}
        </div>
    </div>
</div>

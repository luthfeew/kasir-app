<script>
    let {
        title = '',
        class: className = '',
        padding = 'p-5',
        children,
    } = $props();
</script>

<section class="rounded-2xl border border-slate-200 bg-white shadow-sm {className}">
    {#if title}
        <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-800">{title}</h2>
        </header>
    {/if}
    <div class={padding}>
        {@render children?.()}
    </div>
</section>



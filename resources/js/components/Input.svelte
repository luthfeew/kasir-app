<script>
    let {
        label,
        name,
        type = 'text',
        value = $bindable(''),
        error = '',
        placeholder = '',
        class: className = '',
        ...rest
    } = $props();
</script>

<label class="block {className}">
    {#if label}
        <span class="mb-1.5 block text-sm font-medium text-slate-700">{label}</span>
    {/if}
    <input
        {type}
        {name}
        {placeholder}
        bind:value
        class="w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 {error
            ? 'border-rose-400'
            : 'border-slate-300'}"
        {...rest}
    />
    {#if error}
        <span class="mt-1 block text-xs text-rose-600">{error}</span>
    {/if}
</label>



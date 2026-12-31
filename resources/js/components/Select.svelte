<script>
    let {
        label,
        name,
        value = $bindable(''),
        error = '',
        options = [],
        placeholder = 'Pilih salah satu',
        class: className = '',
        ...rest
    } = $props();
</script>

<label class="block {className}">
    {#if label}
        <span class="mb-1.5 block text-sm font-medium text-slate-700">{label}</span>
    {/if}
    <select
        {name}
        bind:value
        class="w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 {error
            ? 'border-rose-400'
            : 'border-slate-300'}"
        {...rest}
    >
        <option value="">{placeholder}</option>
        {#each options as option}
            <option value={option.value}>{option.label}</option>
        {/each}
    </select>
    {#if error}
        <span class="mt-1 block text-xs text-rose-600">{error}</span>
    {/if}
</label>



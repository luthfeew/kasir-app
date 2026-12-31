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
        class="select-field w-full {error ? 'select-field-error' : ''}"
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



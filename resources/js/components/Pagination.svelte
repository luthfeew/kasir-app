<script>
    import { Link } from '@inertiajs/svelte';

    let { paginator = null, class: className = '' } = $props();
</script>

{#if paginator && paginator.last_page > 1}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm {className}">
        <div class="text-slate-500">
            Menampilkan {paginator.from ?? 0}–{paginator.to ?? 0} dari {paginator.total} data
        </div>
        <div class="flex flex-wrap items-center gap-1">
            {#each paginator.links as link}
                {#if link.url}
                    <Link
                        href={link.url}
                        preserveScroll
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition {link.active
                            ? 'bg-emerald-600 text-white'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}"
                    >
                        {link.label}
                    </Link>
                {:else}
                    <span class="px-2 py-1.5 text-xs text-slate-400">{link.label}</span>
                {/if}
            {/each}
        </div>
    </div>
{/if}

<script>
    import { useForm } from '@inertiajs/svelte';
    import AppLayout from '../layouts/AppLayout.svelte';
    import Card from '../components/Card.svelte';
    import Input from '../components/Input.svelte';
    import Button from '../components/Button.svelte';

    let { hasSesi = false } = $props();

    const form = useForm({ saldo_awal: '' });

    function submit(event) {
        event.preventDefault();
        form.post('/buka_kasir');
    }
</script>

<AppLayout title="Buka Kasir">
    <div class="mx-auto max-w-xl">
        <Card title="Buka Kasir">
            {#if hasSesi}
                <p class="text-sm text-slate-600">Anda sudah membuka kasir hari ini.</p>
            {:else}
                <form onsubmit={submit} class="space-y-4">
                    <Input
                        type="number"
                        name="saldo_awal"
                        label="Saldo Awal"
                        min="0"
                        bind:value={form.saldo_awal}
                        error={form.errors.saldo_awal}
                    />
                    <div class="flex gap-2">
                        <Button type="submit" disabled={form.processing}>Simpan</Button>
                        <Button variant="secondary" onclick={() => form.reset()}>Reset</Button>
                    </div>
                </form>
            {/if}
        </Card>
    </div>
</AppLayout>



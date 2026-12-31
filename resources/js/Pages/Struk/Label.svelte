<script>
    import StrukLayout from '../../layouts/StrukLayout.svelte';

    let { produk, meta = {} } = $props();

    const header = $derived(meta?.header ?? []);
    const rupiah = (n) => 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');

    // Barcode Code128 sederhana (bar berdasarkan pola bit) - cukup untuk scan SKU.
    function code128Bars(text) {
        const patterns = [
            '11011001100', '11001101100', '11001100110', '10010011000', '10010001100', '10001001100',
            '10011001000', '10011000100', '10001100100', '11001001000', '11001000100', '11000100100',
            '10110011100', '10011011100', '10011001110', '10111001100', '10011101100', '10011100110',
            '11001110010', '11001011100', '11001001110', '11011100100', '11001110100', '11101101110',
            '11101001100', '11100101100', '11100100110', '11101100100', '11100110100', '11100110010',
            '11011011000', '11011000110', '11000110110', '10100011000', '10001011000', '10001000110',
            '10110001000', '10001101000', '10001100010', '11010001000', '11000101000', '11000100010',
            '10110111000', '10110001110', '10001101110', '10111011000', '10111000110', '10001110110',
            '11101110110', '11010001110', '11000101110', '11011101000', '11011100010', '11011101110',
            '11101011000', '11101000110', '11100010110', '11101101000', '11101100010', '11100011010',
            '11101111010', '11001000010', '11110001010', '10100110000', '10100001100', '10010110000',
            '10010000110', '10000101100', '10000100110', '10110010000', '10110000100', '10011010000',
            '10011000010', '10000110100', '10000110010', '11000010010', '11001010000', '11110111010',
            '11000010100', '10001111010', '10100111100', '10010111100', '10010011110', '10111100100',
            '10011110100', '10011110010', '11110100100', '11110010100', '11110010010', '11011011110',
            '11011110110', '11110110110', '10101111000', '10100011110', '10001011110', '10111101000',
            '10111100010', '11110101000', '11110100010', '10111011110', '10111101110', '11101011110',
            '11110101110', '11010000100', '11010010000', '11010011100', '1100011101011',
        ];
        const startB = 104;
        let bits = patterns[startB];
        for (const ch of text) {
            const code = ch.charCodeAt(0) - 32;
            if (code < 0 || code > 94) continue;
            bits += patterns[code];
        }
        // checksum
        let sum = startB;
        let i = 1;
        for (const ch of text) {
            const code = ch.charCodeAt(0) - 32;
            if (code < 0 || code > 94) continue;
            sum += code * i++;
        }
        bits += patterns[sum % 103];
        bits += patterns[106];
        return bits;
    }

    const bars = $derived(code128Bars(produk.sku || ''));
</script>

<StrukLayout paperWidth={meta?.paper_width ?? 58} title={`Label ${produk.nama}`}>
    <div class="text-center">
        {#if header[0]}
            <div class="text-xs font-bold">{header[0]}</div>
        {/if}
        <div class="mt-1 text-[13px] font-bold leading-tight">{produk.nama}</div>
        <div class="mt-0.5 text-lg font-bold">{rupiah(produk.harga_jual)}</div>
        <div class="text-[10px]">/ {produk.satuan}</div>
    </div>

    <div class="mt-2 flex justify-center">
        <svg viewBox="0 0 {bars.length} 40" width={Math.min(bars.length, 260)} height="44" preserveAspectRatio="none">
            {#each bars.split('') as bit, idx}
                {#if bit === '1'}
                    <rect x={idx} y="0" width="1" height="40" fill="#000" />
                {/if}
            {/each}
        </svg>
    </div>
    <div class="mt-0.5 text-center font-mono text-[11px] tracking-widest">{produk.sku}</div>
</StrukLayout>

export function rupiah(value) {
    const number = Number(value ?? 0);

    return 'Rp ' + number.toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

export function angka(value) {
    const number = Number(value ?? 0);

    return number.toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

export function today() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

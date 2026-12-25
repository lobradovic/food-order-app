export function formatCena(iznos: number): string {
    return `${Number(iznos).toLocaleString('sr-Latn-RS')} RSD`;
}

export function formatDatum(datum: string | null | undefined): string {
    if (!datum) return '';

    const [godina, mesec, dan] = datum.split('-');

    return `${dan}.${mesec}.${godina}.`;
}

export function danUNedelji(datum: string): string {
    const dan = new Date(`${datum}T00:00:00`).toLocaleDateString('sr-Latn-RS', { weekday: 'long' });

    return dan.charAt(0).toUpperCase() + dan.slice(1);
}

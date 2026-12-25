export interface Vrsta<T> {
    tip: string;
    naziv: string;
    jela: T[];
}

// Redosled kojim se vrste jela prikazuju, sa nazivom u množini.
const NAZIVI: Record<string, string> = {
    'Glavno jelo': 'Glavna jela',
    'Supa/Čorba': 'Supe i čorbe',
    Salata: 'Salate',
    Kolač: 'Deserti',
    Pecivo: 'Peciva',
};

const REDOSLED = Object.keys(NAZIVI);

// npr. „½ glavno jelo“
export function opisDela(tip: string, porcija: number): string {
    return (porcija === 0.5 ? '½ ' : '') + tip.toLowerCase();
}

export function poVrstama<T extends { tip?: string | null }>(jela: T[]): Vrsta<T>[] {
    const vrste = new Map<string, T[]>();

    for (const jelo of jela) {
        const tip = jelo.tip ?? 'Ostalo';
        vrste.set(tip, [...(vrste.get(tip) ?? []), jelo]);
    }

    const mesto = (tip: string) => (REDOSLED.includes(tip) ? REDOSLED.indexOf(tip) : REDOSLED.length);

    return [...vrste]
        .map(([tip, stavke]) => ({ tip, naziv: NAZIVI[tip] ?? tip, jela: stavke }))
        .sort((a, b) => mesto(a.tip) - mesto(b.tip));
}

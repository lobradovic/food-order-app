// Porudžbine firmi nemaju termin, isporuka se sa njima dogovara posebno.
export function nazivTermina(termin: number | null | undefined): string {
    return termin === null || termin === undefined ? 'Po dogovoru' : `${termin}:00`;
}

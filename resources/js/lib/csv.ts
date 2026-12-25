function csvPolje(vrednost: string): string {
    // Apostrof sprečava Excel da polje koje počinje sa = + - @ izvrši kao formulu.
    const bezbedno = /^[=+\-@\t\r]/.test(vrednost) ? `'${vrednost}` : vrednost;

    return `"${bezbedno.replaceAll('"', '""')}"`;
}

export function preuzmiCsv(naziv: string, redovi: string[][]): void {
    const sadrzaj = '\uFEFF' + redovi.map((red) => red.map(csvPolje).join(';')).join('\r\n');
    const url = URL.createObjectURL(new Blob([sadrzaj], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');

    link.href = url;
    link.download = naziv;
    link.click();
    URL.revokeObjectURL(url);
}

@php
    $novac = fn (float $iznos) => number_format($iznos, 2, ',', '.');
    $period = $od->equalTo($do) ? $od->format('d.m.Y.') : $od->format('d.m.Y.') . ' – ' . $do->format('d.m.Y.');
    $naslov = $firma ? 'Profaktura' : 'Izveštaj o porudžbinama';
    $prodavac = config('restoran');
@endphp
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>{{ $naslov }} {{ $broj }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1c1c1c; }
        h1 { font-size: 17pt; font-weight: normal; margin: 0 0 4px; }
        h2 { font-size: 11pt; margin: 22px 0 6px; }
        p { margin: 0 0 3px; }
        table { width: 100%; border-collapse: collapse; }
        .podaci { margin: 18px 0 22px; }
        .podaci td { width: 50%; vertical-align: top; padding-right: 12px; }
        .oznaka { color: #8a6a4f; font-size: 8.5pt; }
        .stavke th { text-align: left; font-size: 8.5pt; color: #8a6a4f; border-bottom: 1.5px solid #c19977; padding: 5px 6px; }
        .stavke td { border-bottom: 1px solid #e5e0da; padding: 5px 6px; }
        .stavke tr { page-break-inside: avoid; }
        .stavke .broj { text-align: right; white-space: nowrap; }
        .ukupno td { font-weight: bold; font-size: 11pt; border-bottom: none; border-top: 1.5px solid #1c1c1c; padding-top: 8px; }
        .napomena { margin-top: 26px; font-size: 8.5pt; color: #5a4a52; }
    </style>
</head>
<body>
    <h1>{{ $naslov }}</h1>
    @if ($broj)
        <p>Broj: {{ $broj }}</p>
    @endif
    <p>Datum izdavanja: {{ now()->format('d.m.Y.') }}</p>
    <p>Period: {{ $period }}</p>

    <table class="podaci">
        <tr>
            <td>
                <p class="oznaka">{{ $firma ? 'Prodavac' : 'Restoran' }}</p>
                <p><strong>{{ $prodavac['naziv'] }}</strong></p>
                @if ($prodavac['adresa']) <p>{{ $prodavac['adresa'] }}</p> @endif
                @if ($prodavac['pib']) <p>PIB: {{ $prodavac['pib'] }}</p> @endif
                @if ($prodavac['maticni_broj']) <p>Matični broj: {{ $prodavac['maticni_broj'] }}</p> @endif
                @if ($prodavac['racun']) <p>Tekući račun: {{ $prodavac['racun'] }}</p> @endif
                @if ($prodavac['email']) <p>{{ $prodavac['email'] }}</p> @endif
            </td>
            <td>
                @if ($firma)
                    <p class="oznaka">Kupac</p>
                    <p><strong>{{ $firma->naziv }}</strong></p>
                    <p>{{ $firma->adresa }}</p>
                    <p>PIB: {{ $firma->pib }}</p>
                    <p>Matični broj: {{ $firma->maticni_broj }}</p>
                    <p>{{ $firma->email }}</p>
                @endif
            </td>
        </tr>
    </table>

    @if ($poFirmama->isNotEmpty())
        <h2>Po kupcima</h2>
        <table class="stavke">
            <thead>
                <tr>
                    <th>Kupac</th>
                    <th class="broj">Porudžbina</th>
                    <th class="broj">Iznos (RSD)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($poFirmama as $red)
                    <tr>
                        <td>{{ $red['naziv'] }}</td>
                        <td class="broj">{{ $red['porudzbina'] }}</td>
                        <td class="broj">{{ $novac($red['iznos']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <h2>Po jelima</h2>
    @endif

    <table class="stavke">
        <thead>
            <tr>
                <th>Rb.</th>
                <th>Naziv</th>
                <th class="broj">Količina</th>
                <th class="broj">Cena (RSD)</th>
                <th class="broj">Iznos (RSD)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($stavke as $stavka)
                <tr>
                    <td>{{ $loop->iteration }}.</td>
                    <td>{{ $stavka['naziv'] }}</td>
                    <td class="broj">{{ $stavka['kolicina'] }}</td>
                    <td class="broj">{{ $novac($stavka['cena']) }}</td>
                    <td class="broj">{{ $novac($stavka['iznos']) }}</td>
                </tr>
            @endforeach
            <tr class="ukupno">
                <td colspan="2">Ukupno</td>
                <td class="broj">{{ $stavke->sum('kolicina') }}</td>
                <td></td>
                <td class="broj">{{ $novac($ukupno) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="napomena">Otkazane porudžbine nisu uračunate.@if ($firma) Profaktura nije fiskalni račun.@endif</p>
</body>
</html>

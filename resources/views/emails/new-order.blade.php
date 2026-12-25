{{-- resources/views/emails/nova-porudzbina.blade.php --}}
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cinzel:wght@400..900&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Quicksand:wght@300..700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300..700;1,300..700&display=swap');

        body {
            font-family: "Helvetica", sans-serif;
            font-size: 14px;
            color: #1c1c1c;
        }

        table {
            border-collapse: collapse;
            width: 60%;
            margin-top: 10px;
        }

        th,
        td {
            text-align: left;
            padding: 6px 8px;
            border-bottom: 1px solid #ddd;
        }

        thead th {
            border-bottom: 2px solid #1c1c1c;
        }

        tfoot td {
            border-top: 2px solid #1c1c1c;
            border-bottom: none;
            font-weight: bold;
            padding-top: 10px;
        }

        tfoot .tfoot-label {
            text-align: right;
        }

        .container {
            max-width: 80%;
            margin: 0 auto;
            padding: .5em 2em;
            min-height: 100vh
        }

        .margin-top-2 {
            margin-top: 2em
        }

        .table {
            display: flex;
            justify-content: center;
            flex-direction: column;
            align-items: center;
        }

        h1,
        h2,
        h3 {
            font-family: 'Cinzel', serif
        }

        th,
        td,
        a,
        p {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.2em;
            text-decoration: none;
            color: #1c1c1c;
        }

        a:visited {
            color: #1c1c1c
        }

        .disclaimer {
            font-weight: bolder;
            padding-left: 2em;
        }

        .signature {
            display: flex;
            padding: 0 10em;
        }

        .signature div a,
        .signature div p,
        .signature div a:visited {
            color: #fff;
        }

        .signature-img {
            max-width: 80%;
            max-height: 80%;
            filter: invert(1);
        }

        .signature-img-div {
            width: 30%;
            display: flex;
            justify-content: flex-start;
            align-items: center
        }

        .hero-background {
            background:
                linear-gradient(135deg,
                    rgba(28, 28, 28, 0.96) 0%,
                    rgba(90, 73, 61, 0.93) 35%,
                    rgba(159, 124, 96, 0.93) 70%,
                    rgba(193, 153, 119, 0.93) 100%),
                url('{{ asset('images/hero-sto-blur.jpg') }}');

            color: #fff;
            padding: 1em 2em;
        }

        .content
        {
            padding-left:2em;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="hero-background">
            <h2>Nova porudžbina</h2>
        </div>
        <div class="content">
            <p><strong>Korisnik:</strong> {{ $rezervacija->user->name }}</p>
            <p><strong>Termin:</strong> {{ $rezervacija->nazivTermina() }}</p>
            <p><strong>Adresa:</strong> {{ $rezervacija->adresa }}</p>
            @if ($rezervacija->napomena)
                <p><strong>Napomena:</strong> {{ $rezervacija->napomena }}</p>
            @endif

            <div class="table">
                <h3 class="margin-top-2">Spisak stavki porudžbine</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Jelo</th>
                            <th>Količina</th>
                            <th>Cena</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rezervacija->stavkas as $stavka)
                            <tr>
                                <td>
                                    {{ $stavka->naziv }}
                                    @if ($stavka->sastav) <br><small>{{ $stavka->sastav }}</small> @endif
                                </td>
                                <td>{{ $stavka->kolicina }}</td>
                                <td>{{ $stavka->trenutna_cena * $stavka->kolicina }} RSD</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td></td>
                            <td class="tfoot-label">Ukupno:</td>
                            <td>{{ $rezervacija->stavkas->sum(fn ($s) => $s->trenutna_cena * $s->kolicina) }} RSD</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="disclaimer">
            <p>Nemojte odgovarati na ovu poruku.</p>
        </div>
        <div class="signature hero-background">
            <div class="signature-img-div">
                <img class="signature-img" src="{{ $message->embed(public_path('images/logo-black-svg.svg')) }}" alt="logo" />
            </div>
            <div>
                <a href="https://www.restoranpavle.com">restoranpavle.com</a>
                <p>+381 69 620 007</p>
                <p>Mike Petrovića Alasa 12,14, Beograd</p>
            </div>
        </div>
    </div>
</body>

</html>
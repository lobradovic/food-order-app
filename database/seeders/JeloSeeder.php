<?php

namespace Database\Seeders;

use App\Models\Jelo;
use App\Models\TipJela;
use Illuminate\Database\Seeder;

class JeloSeeder extends Seeder
{
    /**
     * Raniji nazivi bez kvačica. Postojeće jelo se preimenuje, da porudžbine i ponude ostanu vezane za njega.
     */
    private const STARI_NAZIVI = [
        'Pileci stapici sa susamom' => 'Pileći štapići sa susamom',
        'Lovacka snicla' => 'Lovačka šnicla',
        'Penne carbonara' => 'Pene karbonara',
        'Becka snicla' => 'Bečka šnicla',
    ];

    /**
     * Tip jela => [naziv, cena, opis, stalna ponuda].
     */
    private const JELA = [
        'Glavno jelo' => [
            ['Bečka šnicla', 550, 'Pohovana svinjska šnicla sa pomfritom i kriškom limuna', true],
            ['Lovačka šnicla', 550, 'Svinjska šnicla u kremastom sosu od pečuraka, uz pire', false],
            ['Pileći štapići sa susamom', 550, 'Hrskavi komadi piletine u susamu, uz tartar sos', false],
            ['Dimljeni batak', 550, 'Sporo pečen dimljeni batak sa pekarskim krompirom', false],
            ['Lazanja bolonjeze', 550, 'Domaći ragu od junetine, bešamel i zapečeni sir', false],
            ['Pene karbonara', 550, 'Testenina sa slaninom, žumancetom i parmezanom', false],
            ['Karađorđeva šnicla', 680, 'Rolovana šnicla punjena kajmakom, uz pomfrit i tartar', true],
            ['Pileći file na žaru', 560, 'Marinirani pileći file sa grilovanim povrćem', true],
            ['Piletina u sosu od kikirikija', 590, 'Sočna piletina u blago pikantnom sosu, uz pirinač', false],
            ['Ćevapi', 620, 'Deset ćevapa sa roštilja, uz luk i pomfrit', true],
            ['Pljeskavica', 580, 'Juneća pljeskavica sa roštilja, uz urnebes i pomfrit', true],
            ['Punjene paprike', 520, 'Paprike punjene mesom i pirinčem, u paradajz sosu uz pire', false],
            ['Sarma', 540, 'Kiseli kupus, mleveno meso i pirinač, uz dimljena rebra', false],
            ['Musaka od krompira', 510, 'Slojevi krompira i mlevenog mesa, sa kiselim mlekom', false],
            ['Juneći gulaš', 620, 'Junetina krčkana sa lukom i crvenom paprikom, uz pire', false],
            ['Svinjski rolat', 580, 'Pečeni rolat sa začinskim biljem i pekarskim krompirom', false],
            ['Prebranac sa kobasicom', 460, 'Pasulj zapečen sa lukom i domaćom kobasicom', false],
            ['Mućkalica', 640, 'Leskovačka mućkalica od svinjskog mesa i pečene paprike', false],
            ['Špagete bolonjeze', 490, 'Špagete sa sosom od mlevenog mesa i paradajza', true],
            ['Povrtni rižoto', 450, 'Kremasti rižoto sa tikvicama, paprikom i parmezanom', true],
            // Skuplja jela, zamišljena za specijalitet dana.
            ['Biftek u sosu od zelenog bibera', 1650, 'Juneći biftek, kremasti sos od zelenog bibera i grilovano povrće', false],
            ['Grilovani losos', 1350, 'File lososa sa blitvom, krompirom i limun sosom', false],
            ['Jagnjetina ispod sača', 1290, 'Sporo pečena jagnjetina sa krompirom iz sača', false],
            ['Teletina u mlečnom sosu', 1150, 'Teletina kuvana u mleku, sa korenastim povrćem i pireom', false],
            ['Ramstek na žaru', 1450, 'Odležani ramstek sa puterom od začinskog bilja i pomfritom', false],
            ['Pastrmka na žaru', 980, 'Cela pastrmka sa belim lukom, peršunom i krompir salatom', false],
            ['Plata suhomesnatih proizvoda', 5500, 'Pršuta, kulen, pečenica, sirevi i masline, za proslave do 10 osoba', false],
        ],
        'Supa/Čorba' => [
            ['Pileća supa', 220, 'Bistra supa sa domaćim rezancima', true],
            ['Teleća čorba', 280, 'Gusta čorba sa povrćem i kiselom pavlakom', true],
            ['Riblja čorba', 320, 'Pikantna čorba od rečne ribe', false],
            ['Paradajz čorba', 210, 'Kremasta čorba od paradajza sa bosiljkom', false],
            ['Potaž od bundeve', 240, 'Krem čorba od bundeve sa semenkama', false],
            ['Čorba od pečuraka', 240, 'Krem čorba od šampinjona i pavlake', false],
        ],
        'Salata' => [
            ['Šopska salata', 260, 'Paradajz, krastavac, paprika, luk i rendani sir', true],
            ['Srpska salata', 230, 'Paradajz, krastavac, paprika i luk', true],
            ['Kupus salata', 160, 'Svež kupus sa uljem i sirćetom', true],
            ['Grčka salata', 320, 'Paradajz, krastavac, masline, crveni luk i feta sir', false],
            ['Cezar salata', 420, 'Zelena salata, piletina, krutoni, parmezan i cezar preliv', false],
            ['Vitaminska salata', 200, 'Kupus, šargarepa, cvekla i limun', false],
            ['Krompir salata', 210, 'Kuvani krompir, crveni luk i peršun', false],
            ['Pečena paprika sa belim lukom', 250, 'Marinirana pečena paprika sa belim lukom', false],
            ['Tarator salata', 220, 'Kiselo mleko, krastavac, beli luk i mirođija', false],
        ],
        'Pecivo' => [
            ['Lepinja', 60, 'Topla lepinja iz peći', true],
            ['Domaći hleb', 50, 'Dve kriške domaćeg belog hleba', true],
            ['Integralna zemička', 70, 'Zemička od integralnog brašna sa semenkama', true],
            ['Projica', 80, 'Kukuruzna projica sa sirom', false],
            ['Pogačica sa čvarcima', 110, 'Lisnata pogačica sa domaćim čvarcima', false],
            ['Fokača', 130, 'Fokača sa maslinovim uljem i ruzmarinom', false],
        ],
        'Kolač' => [
            ['Čokoladni brauni', 240, 'Sočni brauni sa komadićima oraha', true],
            ['Baklava', 220, 'Kore sa orasima u sirupu od limuna', true],
            ['Palačinke sa kremom', 260, 'Dve palačinke sa čokoladnim kremom i plazmom', true],
            ['Čizkejk sa malinama', 310, 'Hladni čizkejk sa prelivom od malina', false],
            ['Tiramisu', 320, 'Piškote, maskarpone, kafa i kakao', false],
            ['Krempita', 250, 'Lisnate kore sa laganim kremom od vanile', false],
            ['Pita sa jabukama', 190, 'Domaća pita sa jabukama i cimetom', false],
            ['Vanilice', 150, 'Sitni kolači sa orasima i pekmezom od kajsije', false],
        ],
    ];

    /**
     * Može da se pokrene i nad postojećom bazom: jela koja već postoje, pa i obrisana, ostaju kakva jesu.
     */
    public function run(): void
    {
        $this->ispraviStaraJela();

        foreach (self::JELA as $tip => $jela) {
            $tipId = TipJela::where('naziv_tipa', $tip)->value('id');

            foreach ($jela as [$naziv, $cena, $opis, $stalna]) {
                Jelo::withTrashed()->firstOrCreate(['naziv_jela' => $naziv], [
                    'cena' => $cena,
                    'opis' => $opis,
                    'stalna_ponuda' => $stalna,
                    'tip_jela_id' => $tipId,
                ]);
            }
        }
    }

    /**
     * Prva verzija seedera je imala nazive bez kvačica i kratke opise.
     */
    private function ispraviStaraJela(): void
    {
        $stariOpisi = [
            'Idealna plata za proslave',
            'Hrskavi obrok',
            'Kremasta i ukusna',
            'Italijanski specijalitet',
            'Najbolja karbonara',
            'Svez ukus dima',
            'Kultno jelo za svaki dan',
        ];
        $opisi = collect(self::JELA['Glavno jelo'])->pluck(2, 0);

        foreach (Jelo::whereIn('opis', $stariOpisi)->get() as $jelo) {
            $naziv = self::STARI_NAZIVI[$jelo->naziv_jela] ?? $jelo->naziv_jela;

            $jelo->update(['naziv_jela' => $naziv, 'opis' => $opisi[$naziv] ?? $jelo->opis]);
        }
    }
}

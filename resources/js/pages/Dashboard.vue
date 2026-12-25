<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { danUNedelji, formatBroj, formatCena, formatDatum } from '@/lib/format'

const props = defineProps({
  title: String,
  danas: String,
  brojke: Object,
  poJelima: Array,
  novePorudzbine: Number,
  zaStampu: Boolean,
  firmeNaCekanju: Number,
  daniBezPonude: Array,
  comboBezJela: Array,
})

const zadaci = computed(() => [
  ...(props.novePorudzbine
    ? [{ tekst: `Nove porudžbine koje čekaju da ih prihvatiš: ${props.novePorudzbine}`, dugme: 'Pogledaj', href: '/rezervacija' }]
    : []),
  ...props.daniBezPonude.map((datum) => ({
    tekst: `Nema aktivne dnevne ponude za ${datum === props.danas ? 'danas' : `${danUNedelji(datum).toLowerCase()}, ${formatDatum(datum)}`}`,
    dugme: 'Unesi',
    href: '/dnevna-ponuda',
  })),
  ...props.comboBezJela.map(({ naziv, nedostaje }) => ({
    tekst: `${naziv} danas nije na meniju, jer u ponudi nema: ${nedostaje.join(', ').toLowerCase()}`,
    dugme: 'Dodaj u ponudu',
    href: '/dnevna-ponuda',
  })),
  ...(props.firmeNaCekanju
    ? [{ tekst: `Firme koje čekaju odobrenje: ${props.firmeNaCekanju}`, dugme: 'Pogledaj', href: '/firme' }]
    : []),
])
</script>

<template>
  <section class="razdvoj">
    <h2 class="section-heading">Treba uraditi</h2>
    <p v-if="zadaci.length === 0" class="prazno">Sve je spremno, trenutno nema ničega na čekanju.</p>
    <ul v-else class="stavke zadaci">
      <li v-for="zadatak in zadaci" :key="zadatak.tekst">
        <span>{{ zadatak.tekst }}</span>
        <Link :href="zadatak.href" class="dugme">{{ zadatak.dugme }}</Link>
      </li>
    </ul>
  </section>

  <section>
    <h2 class="section-heading">Današnje porudžbine</h2>
    <p v-if="brojke.porudzbine === 0" class="prazno">Danas još nema porudžbina.</p>
    <template v-else>
      <div class="alatke razdvoj">
        <dl class="brojke">
          <div><dt>Porudžbina</dt><dd>{{ brojke.porudzbine }}</dd></div>
          <div><dt>Porcija</dt><dd>{{ formatBroj(brojke.porcije) }}</dd></div>
          <div><dt>Iznos</dt><dd class="price-cell">{{ formatCena(brojke.iznos) }}</dd></div>
        </dl>
        <div class="akcije">
          <template v-if="zaStampu">
            <a :href="`/pdf/nalepnice?datum=${danas}`" target="_blank" class="dugme">Nalepnice</a>
            <a :href="`/pdf/orders?datum=${danas}`" target="_blank" class="dugme">Radni nalog</a>
          </template>
          <Link href="/rezervacija" class="dugme dugme-glavno">Sve porudžbine</Link>
        </div>
      </div>

      <h3 class="podnaslov">Po jelima</h3>
      <ul class="zbir">
        <li v-for="{ jelo, kolicina } in poJelima" :key="jelo">{{ jelo }} × <strong>{{ formatBroj(kolicina) }}</strong></li>
      </ul>
    </template>
  </section>
</template>

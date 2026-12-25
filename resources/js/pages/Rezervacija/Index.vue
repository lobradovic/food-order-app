<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import StatusOznaka from '@/components/StatusOznaka.vue'
import { danUNedelji, formatBroj, formatCena, formatDatum } from '@/lib/format'
import { nazivTermina } from '@/lib/termin'
import { promeniStatus } from '@/actions/App/Http/Controllers/RezervacijaController'

const props = defineProps({
  rezervacije: Array,
  statusi: { type: Array, default: () => [] },
  firme: { type: Array, default: () => [] },
  firmaId: Number,
  od: String,
  do: String,
  danas: String,
  mozeDaUpravlja: Boolean,
  title: String,
})

const korisnikId = ref(null)

const korisnici = computed(() => {
  const poId = new Map(props.rezervacije.map((r) => [r.user_id, r.user?.name ?? 'Nepoznat korisnik']))

  return [...poId].map(([id, name]) => ({ id, name })).sort((a, b) => a.name.localeCompare(b.name, 'sr-Latn'))
})

const izabraniKorisnik = computed(() => korisnici.value.find((k) => k.id === korisnikId.value)?.id ?? null)

const prikazane = computed(() =>
  izabraniKorisnik.value === null
    ? props.rezervacije
    : props.rezervacije.filter((r) => r.user_id === izabraniKorisnik.value),
)

// Otkazane porudžbine se vide u tabeli, ali ne ulaze u zbir.
const zaZbir = computed(() => prikazane.value.filter((r) => r.status?.naziv_statusa !== 'Otkazana'))

const zbirPoJelu = computed(() => {
  const zbir = {}
  // Combo obrok se razlaže na jela, pa polovine ulaze kao 0,5 porcije.
  for (const { jelo, kolicina } of zaZbir.value.flatMap((r) => r.stavkas).flatMap((s) => s.porcije)) {
    zbir[jelo] = (zbir[jelo] ?? 0) + kolicina
  }

  return Object.entries(zbir).sort((a, b) => b[1] - a[1])
})

const ukupnoPorcija = computed(() => zbirPoJelu.value.reduce((sum, [, kolicina]) => sum + kolicina, 0))
const ukupanIznos = computed(() => zaZbir.value.reduce((sum, r) => sum + ukupno(r), 0))

// Profaktura obuhvata sve korisnike, bez obzira na izabranog u filteru.
const imaZaObracun = computed(() => props.rezervacije.some((r) => r.status?.naziv_statusa !== 'Otkazana'))

const jedanDan = computed(() => props.od === props.do)

const adresaProfakture = computed(() => {
  const params = new URLSearchParams({ od: props.od, do: props.do })
  if (props.firmaId) params.set('firma', props.firmaId)

  return `${props.mozeDaUpravlja ? '/pdf/profaktura' : '/porudzbine-firme/profaktura'}?${params}`
})

function prikazi(izmene) {
  const { od, do: kraj, firma } = { od: props.od, do: props.do, firma: props.firmaId, ...izmene }

  router.get(
    window.location.pathname,
    { od, do: kraj, ...(firma ? { firma } : {}) },
    { preserveState: true, preserveScroll: true },
  )
}

// Datumi su u obliku GGGG-MM-DD, pa mogu da se porede kao tekst.
function promeniOd(od) {
  if (od) prikazi({ od, do: od > props.do ? od : props.do })
}

function promeniDo(kraj) {
  if (kraj) prikazi({ od: kraj < props.od ? kraj : props.od, do: kraj })
}

function periodMeseca(pomeraj) {
  const [godina, mesec] = props.danas.split('-').map(Number)
  const datum = (d) => d.toISOString().slice(0, 10)

  return {
    od: datum(new Date(Date.UTC(godina, mesec - 1 + pomeraj, 1))),
    do: datum(new Date(Date.UTC(godina, mesec + pomeraj, 0))),
  }
}

const brziPeriodi = computed(() => [
  { naziv: 'Danas', od: props.danas, do: props.danas },
  { naziv: 'Ovaj mesec', ...periodMeseca(0) },
  { naziv: 'Prošli mesec', ...periodMeseca(-1) },
])

const showDetalji = ref(false)
const viewing = ref(null)

function otvoriDetalje(rezervacija) {
  viewing.value = rezervacija
  showDetalji.value = true
}

function zatvoriDetalje() {
  showDetalji.value = false
}

function ukupno(rezervacija) {
  return rezervacija.stavkas.reduce((sum, s) => sum + s.trenutna_cena * s.kolicina, 0)
}

function izmeniStatus(rezervacija, statusId) {
  const action = promeniStatus(rezervacija.id)
  router.visit(action.url, {
    method: action.method,
    data: { status_id: statusId },
    preserveScroll: true,
  })
}
</script>

<template>
  <div class="filteri razdvoj">
    <div class="polje">
      <label for="filter-od">Od</label>
      <input id="filter-od" type="date" :value="od" @change="promeniOd($event.target.value)" />
    </div>
    <div class="polje">
      <label for="filter-do">Do</label>
      <input id="filter-do" type="date" :value="props.do" @change="promeniDo($event.target.value)" />
    </div>
    <div v-if="mozeDaUpravlja" class="polje">
      <label for="filter-firma">Firma</label>
      <select id="filter-firma" :value="firmaId ?? ''" @change="prikazi({ firma: $event.target.value })">
        <option value="">Sve</option>
        <option v-for="f in firme" :key="f.id" :value="f.id">{{ f.naziv }}</option>
      </select>
    </div>
    <div class="polje">
      <label for="filter-korisnik">{{ mozeDaUpravlja ? 'Korisnik' : 'Zaposleni' }}</label>
      <select id="filter-korisnik" :value="izabraniKorisnik ?? ''" @change="korisnikId = $event.target.value ? +$event.target.value : null">
        <option value="">Svi</option>
        <option v-for="k in korisnici" :key="k.id" :value="k.id">{{ k.name }}</option>
      </select>
    </div>
    <div class="akcije">
      <button
        v-for="p in brziPeriodi"
        :key="p.naziv"
        type="button"
        class="dugme"
        :aria-pressed="od === p.od && props.do === p.do"
        @click="prikazi({ od: p.od, do: p.do })"
      >
        {{ p.naziv }}
      </button>
    </div>
  </div>

  <div v-if="rezervacije.length" class="alatke razdvoj">
    <dl class="brojke">
      <div><dt>Porudžbina</dt><dd>{{ zaZbir.length }}</dd></div>
      <div><dt>Porcija</dt><dd>{{ formatBroj(ukupnoPorcija) }}</dd></div>
      <div><dt>Iznos</dt><dd class="price-cell">{{ formatCena(ukupanIznos) }}</dd></div>
    </dl>
    <div class="akcije">
      <template v-if="mozeDaUpravlja && jedanDan">
        <a :href="`/pdf/nalepnice?datum=${od}`" target="_blank" class="dugme">Nalepnice</a>
        <a :href="`/pdf/orders?datum=${od}`" target="_blank" class="dugme">Radni nalog</a>
      </template>
      <a v-if="imaZaObracun" :href="adresaProfakture" target="_blank" class="dugme dugme-glavno">
        {{ mozeDaUpravlja && !firmaId ? 'Izveštaj (PDF)' : 'Profaktura (PDF)' }}
      </a>
    </div>
  </div>

  <ul v-if="zbirPoJelu.length" class="zbir razdvoj">
    <li v-for="[naziv, kolicina] in zbirPoJelu" :key="naziv">{{ naziv }} × <strong>{{ formatBroj(kolicina) }}</strong></li>
  </ul>

  <p v-if="prikazane.length === 0" class="prazno">Nema porudžbina za izabrani prikaz.</p>
  <table v-else class="table table-siroka">
    <thead>
      <tr>
        <th>Datum</th>
        <th>Termin</th>
        <th>{{ mozeDaUpravlja ? 'Korisnik' : 'Zaposleni' }}</th>
        <th v-if="mozeDaUpravlja">Firma</th>
        <th>Ukupno</th>
        <th>Status</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="r in prikazane" :key="r.id">
        <td data-oznaka="Datum">{{ danUNedelji(r.datum) }}, {{ formatDatum(r.datum) }}</td>
        <td data-oznaka="Termin">{{ nazivTermina(r.termin) }}</td>
        <td class="table-naslov">{{ r.user?.name }}</td>
        <td v-if="mozeDaUpravlja" data-oznaka="Firma">{{ r.firma?.naziv ?? '—' }}</td>
        <td data-oznaka="Ukupno"><span class="price-cell">{{ formatCena(ukupno(r)) }}</span></td>
        <td data-oznaka="Status">
          <select v-if="mozeDaUpravlja" aria-label="Status" :value="r.status_id" @change="izmeniStatus(r, +$event.target.value)">
            <option v-for="s in statusi" :key="s.id" :value="s.id">{{ s.naziv_statusa }}</option>
          </select>
          <StatusOznaka v-else :naziv="r.status?.naziv_statusa" />
        </td>
        <td>
          <div class="akcije"><button type="button" class="dugme" @click="otvoriDetalje(r)">Detalji</button></div>
        </td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showDetalji" @close="zatvoriDetalje">
    <h2 class="section-heading">Porudžbina, {{ formatDatum(viewing?.datum) }}</h2>

    <dl class="podaci">
      <dt>Termin</dt><dd>{{ nazivTermina(viewing?.termin) }}</dd>
      <dt>Korisnik</dt><dd>{{ viewing?.user?.name }}</dd>
      <dt>Adresa</dt><dd>{{ viewing?.adresa }}</dd>
      <template v-if="viewing?.napomena"><dt>Napomena</dt><dd>{{ viewing.napomena }}</dd></template>
    </dl>

    <h3 class="podnaslov">Stavke</h3>
    <ul class="stavke">
      <li v-for="s in viewing?.stavkas ?? []" :key="s.id">
        <div>
          {{ s.naziv }} × {{ s.kolicina }}
          <p v-if="s.sastav" class="sastav">{{ s.sastav }}</p>
        </div>
        <span class="price-cell">{{ formatCena(s.trenutna_cena * s.kolicina) }}</span>
      </li>
    </ul>

    <p class="ukupno"><span>Ukupno</span> <span class="price-cell">{{ formatCena(viewing ? ukupno(viewing) : 0) }}</span></p>

    <div class="akcije">
      <button type="button" class="dugme" @click="zatvoriDetalje">Zatvori</button>
    </div>
  </Modal>
</template>

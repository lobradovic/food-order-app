<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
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
  for (const stavka of zaZbir.value.flatMap((r) => r.stavkas)) {
    const naziv = stavka.jelo?.naziv_jela ?? 'Nepoznato jelo'
    zbir[naziv] = (zbir[naziv] ?? 0) + stavka.kolicina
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

function prikaziMesec(pomeraj) {
  const [godina, mesec] = props.danas.split('-').map(Number)
  const datum = (d) => d.toISOString().slice(0, 10)

  prikazi({
    od: datum(new Date(Date.UTC(godina, mesec - 1 + pomeraj, 1))),
    do: datum(new Date(Date.UTC(godina, mesec + pomeraj, 0))),
  })
}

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

function danUNedelji(datum) {
  const dan= new Date(datum + 'T00:00:00').toLocaleDateString('sr-Latn-RS', {
    weekday: 'long',
  })

  return dan.charAt(0).toUpperCase() +dan.slice(1)
}
</script>

<template>
  <div class="filteri razdvoj">
    <label>Od <input type="date" :value="od" @change="promeniOd($event.target.value)" /></label>
    <label>Do <input type="date" :value="props.do" @change="promeniDo($event.target.value)" /></label>
    <button class="dugme" @click="prikazi({ od: danas, do: danas })">Danas</button>
    <button class="dugme" @click="prikaziMesec(0)">Ovaj mesec</button>
    <button class="dugme" @click="prikaziMesec(-1)">Prošli mesec</button>
    <label v-if="mozeDaUpravlja">
      Firma
      <select :value="firmaId ?? ''" @change="prikazi({ firma: $event.target.value })">
        <option value="">Sve</option>
        <option v-for="f in firme" :key="f.id" :value="f.id">{{ f.naziv }}</option>
      </select>
    </label>
    <label>
      {{ mozeDaUpravlja ? 'Korisnik' : 'Zaposleni' }}
      <select :value="izabraniKorisnik ?? ''" @change="korisnikId = $event.target.value ? +$event.target.value : null">
        <option value="">Svi</option>
        <option v-for="k in korisnici" :key="k.id" :value="k.id">{{ k.name }}</option>
      </select>
    </label>
  </div>

  <div class="pdf-options razdvoj">
      <template v-if="mozeDaUpravlja && jedanDan">
        <a :href="`/pdf/nalepnice?datum=${od}`" target="_blank" class="button-alt">Odštampaj nalepnice</a>
        <a :href="`/pdf/orders?datum=${od}`" target="_blank" class="button-alt">Radni nalog</a>
      </template>
      <a v-if="imaZaObracun" :href="adresaProfakture" target="_blank" class="button-alt">
        {{ mozeDaUpravlja && !firmaId ? 'Izveštaj (PDF)' : 'Profaktura (PDF)' }}
      </a>
  </div>

  <section v-if="zbirPoJelu.length" class="razdvoj">
    <p>
      Porudžbina: <strong>{{ zaZbir.length }}</strong>, porcija: <strong>{{ ukupnoPorcija }}</strong>,
      iznos: <strong class="price-cell">{{ ukupanIznos }} RSD</strong>
    </p>
    <ul class="zbir">
      <li v-for="[naziv, kolicina] in zbirPoJelu" :key="naziv">{{ naziv }} × {{ kolicina }}</li>
    </ul>
  </section>

  <p v-if="prikazane.length === 0">Nema porudžbina za izabrani prikaz.</p>
  <table v-else class="table">
    <thead>
      <tr>
        <th>Dan</th>
        <th>Datum</th>
        <th>Termin</th>
        <th>{{ mozeDaUpravlja ? 'Korisnik' : 'Zaposleni' }}</th>
        <th v-if="mozeDaUpravlja">Firma</th>
        <th>Ukupno</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="r in prikazane" :key="r.id">
        <td>{{ danUNedelji(r.datum) }}</td>
        <td>{{ r.datum }}</td>
        <td>{{ nazivTermina(r.termin) }}</td>
        <td>{{ r.user?.name }}</td>
        <td v-if="mozeDaUpravlja">{{ r.firma?.naziv ?? '—' }}</td>
        <td class="price-cell">{{ ukupno(r) }} RSD</td>
        <td>
          <select v-if="mozeDaUpravlja" :value="r.status_id" @change="izmeniStatus(r, +$event.target.value)">
            <option v-for="s in statusi" :key="s.id" :value="s.id">{{ s.naziv_statusa }}</option>
          </select>
          <template v-else>{{ r.status?.naziv_statusa }}</template>
        </td>
        <td><button class="dugme" @click="otvoriDetalje(r)">Detalji</button></td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showDetalji" @close="zatvoriDetalje">
    <h2 class="section-heading">Rezervacija — {{ viewing?.datum }}, {{ nazivTermina(viewing?.termin) }}</h2>

    <p><strong>Korisnik:</strong> {{ viewing?.user?.name }}</p>
    <p><strong>Adresa:</strong> {{ viewing?.adresa }}</p>
    <p v-if="viewing?.napomena"><strong>Napomena:</strong> {{ viewing.napomena }}</p>

    <h3 style="margin-top: 1em;">Stavke</h3>
    <ul style="list-style: none; padding: 0;">
      <li v-for="s in viewing?.stavkas ?? []" :key="s.id" style="margin-bottom: .5em;">
        {{ s.jelo?.naziv_jela }} × {{ s.kolicina }} —
        <span class="price-cell">{{ s.trenutna_cena * s.kolicina }} RSD</span>
      </li>
    </ul>

    <p class="razdvoj"><strong>Ukupno: <span class="price-cell">{{ viewing ? ukupno(viewing) : 0 }} RSD</span></strong></p>

    <button type="button" class="dugme" @click="zatvoriDetalje">Zatvori</button>
  </Modal>
</template>
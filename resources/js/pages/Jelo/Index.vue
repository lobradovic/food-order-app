<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import { preuzmiCsv } from '@/lib/csv'
import { formatCena } from '@/lib/format'
import { store, update, destroy, pregledCsv, uvezi } from '@/actions/App/Http/Controllers/JeloController'

const props = defineProps({ jela: Array, title: String, tipovi:Array })

const pretraga = ref('')
const prikazana = computed(() => {
  const upit = pretraga.value.trim().toLowerCase()
  if (!upit) return props.jela
  return props.jela.filter((j) => `${j.naziv_jela} ${j.tip_jela?.naziv_tipa ?? ''}`.toLowerCase().includes(upit))
})

const showModal = ref(false)
const editing = ref(null)

const form = ref({
  naziv_jela: '',
  tip_jela_id:null,
  cena: null,
  opis: '',
  stalna_ponuda: false,
})
const errors = ref({})
const processing = ref(false)

function openCreate() {
  editing.value = null
  form.value = { naziv_jela: '', tip_jela_id:null, cena: null, opis: '', stalna_ponuda: false }
  errors.value = {}
  showModal.value = true
}

function openEdit(jelo) {
  editing.value = jelo
  form.value = {
    naziv_jela: jelo.naziv_jela,
    tip_jela_id: jelo.tip_jela_id,
    cena: jelo.cena,
    opis: jelo.opis,
    stalna_ponuda: !!jelo.stalna_ponuda,
  }
  errors.value = {}
  showModal.value = true
}

function close() {
  showModal.value = false
}

function submit() {
  processing.value = true
  const action = editing.value ? update(editing.value.id) : store()

  router.visit(action.url, {
    method: action.method,
    data: form.value,
    onSuccess: () => {
      processing.value = false
      close()
    },
    onError: (e) => {
      processing.value = false
      errors.value = e
    },
  })
}

const showUvoz = ref(false)
const fajl = ref(null)
const pregled = ref([])
const azuriraj = ref(false)

const ispravni = computed(() => pregled.value.filter((r) => !r.greska))
const postojeci = computed(() => ispravni.value.filter((r) => r.postoji))
const zaUvoz = computed(() => (azuriraj.value ? ispravni.value : ispravni.value.filter((r) => !r.postoji)))

function otvoriUvoz() {
  fajl.value = null
  pregled.value = []
  azuriraj.value = false
  errors.value = {}
  showUvoz.value = true
}

function posaljiUvoz(action, data, onSuccess = () => {}) {
  processing.value = true
  errors.value = {}

  router.visit(action.url, {
    method: action.method,
    data,
    preserveScroll: true,
    preserveState: true,
    onSuccess,
    onError: (e) => {
      errors.value = e
    },
    onFlash: (flash) => {
      if (flash.pregledUvoza) pregled.value = flash.pregledUvoza
    },
    onFinish: () => {
      processing.value = false
    },
  })
}

function potvrdiUvoz() {
  const redovi = zaUvoz.value.map(({ naziv_jela, tip_jela_id, cena, opis, stalna_ponuda }) => ({
    naziv_jela,
    tip_jela_id,
    cena,
    opis,
    stalna_ponuda,
  }))

  posaljiUvoz(uvezi(), { redovi, azuriraj: azuriraj.value }, () => {
    showUvoz.value = false
  })
}

function provera(red) {
  if (red.greska) return red.greska
  if (red.postoji) return azuriraj.value ? 'Menja se' : 'Već postoji, preskače se'
  return 'Novo'
}

function preuzmiSablon() {
  preuzmiCsv('jela-sablon.csv', [
    ['Naziv', 'Tip', 'Cena', 'Opis', 'Stalna ponuda'],
    ['Primer: Pileća supa', 'Supa/Čorba', '220', 'Bistra supa sa rezancima', 'Da'],
    ['Primer: Juneći gulaš', 'Glavno jelo', '620', 'Uz pire krompir', 'Ne'],
  ])
}

function obrisi(jelo) {
  if (confirm(`Obrisati jelo "${jelo.naziv_jela}"?`)) {
    router.delete(destroy(jelo.id).url)
  }
}
</script>


<template>
  <div class="alatke razdvoj">
    <div class="akcije">
      <button type="button" class="dugme dugme-glavno" @click="openCreate">Novo jelo</button>
      <button type="button" class="dugme" @click="otvoriUvoz">Uvezi iz CSV-a</button>
    </div>
    <div v-if="jela.length" class="polje">
      <input v-model="pretraga" type="search" placeholder="Naziv ili tip jela" aria-label="Pretraga jela" />
    </div>
  </div>

  <p v-if="!jela.length" class="prazno">Još uvek nema jela. Dodaj ih pojedinačno ili uvezi iz CSV fajla.</p>
  <p v-else-if="!prikazana.length" class="prazno">Nema jela koja odgovaraju pretrazi.</p>
  <table v-else class="table">
    <thead>
      <tr>
        <th>Naziv</th>
        <th>Tip jela</th>
        <th>Cena</th>
        <th>Stalna ponuda</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="jelo in prikazana" :key="jelo.id">
        <td class="table-naslov">{{ jelo.naziv_jela }}</td>
        <td>{{ jelo.tip_jela?.naziv_tipa ?? '—' }}</td>
        <td class="price-cell">{{ formatCena(jelo.cena) }}</td>
        <td data-oznaka="Stalna ponuda">{{ jelo.stalna_ponuda ? 'Da' : 'Ne' }}</td>
        <td class="akcije-celija">
          <div class="akcije">
            <button type="button" class="dugme" @click="openEdit(jelo)">Izmeni</button>
            <button type="button" class="dugme dugme-opasno" @click="obrisi(jelo)">Obriši</button>
          </div>
        </td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showModal" @close="close">
    <h2 class="section-heading">{{ editing ? 'Izmena jela' : 'Novo jelo' }}</h2>

    <form @submit.prevent="submit">
      <div class="polje">
        <label for="jelo-naziv">Naziv</label>
        <input id="jelo-naziv" type="text" v-model="form.naziv_jela" />
        <p v-if="errors.naziv_jela" class="greska">{{ errors.naziv_jela }}</p>
      </div>
      <div class="polje">
        <label for="jelo-tip">Tip jela</label>
        <select id="jelo-tip" v-model="form.tip_jela_id">
          <option :value="null">Nekategorisano</option>
          <option v-for="tip in tipovi" :key="tip.id" :value="tip.id">{{ tip.naziv_tipa }}</option>
        </select>
      </div>
      <div class="polje">
        <label for="jelo-cena">Cena (RSD)</label>
        <input id="jelo-cena" type="number" inputmode="numeric" v-model.number="form.cena" />
        <p v-if="errors.cena" class="greska">{{ errors.cena }}</p>
      </div>
      <div class="polje">
        <label for="jelo-opis">Opis</label>
        <textarea id="jelo-opis" v-model="form.opis" rows="3"></textarea>
      </div>
      <label class="izbor razdvoj"><input type="checkbox" v-model="form.stalna_ponuda" /> Stalna ponuda</label>

      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno" :disabled="processing">Sačuvaj</button>
        <button type="button" class="dugme" @click="close">Otkaži</button>
      </div>
    </form>
  </Modal>

  <Modal :show="showUvoz" @close="showUvoz = false">
    <h2 class="section-heading">Uvoz jela</h2>

    <form v-if="!pregled.length" @submit.prevent="posaljiUvoz(pregledCsv(), { fajl })">
      <p>Kolone su Naziv, Tip, Cena, Opis i Stalna ponuda (Da ili Ne). Opis i stalna ponuda mogu da ostanu prazni.</p>
      <p class="razdvoj">Najlakše je da preuzmeš šablon, popuniš ga u Excelu i sačuvaš kao CSV. Tipovi su: {{ tipovi.map((t) => t.naziv_tipa).join(', ') }}.</p>
      <div class="razdvoj">
        <input type="file" accept=".csv,.txt" required aria-label="CSV fajl" @change="fajl = $event.target.files[0]" />
        <p v-if="errors.fajl" class="greska">{{ errors.fajl }}</p>
      </div>
      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno" :disabled="processing || !fajl">Pregledaj</button>
        <button type="button" class="dugme" @click="preuzmiSablon">Preuzmi šablon</button>
      </div>
    </form>

    <template v-else>
      <p>
        Novih: <strong>{{ ispravni.length - postojeci.length }}</strong>, već postoji: <strong>{{ postojeci.length }}</strong>,
        sa greškom: <strong>{{ pregled.length - ispravni.length }}</strong>. Redovi sa greškom se preskaču.
      </p>
      <label v-if="postojeci.length" class="izbor">
        <input type="checkbox" v-model="azuriraj" /> Izmeni i jela koja već postoje
      </label>
      <div class="lista-skrol razdvoj">
        <table class="table">
          <thead>
            <tr><th>Jelo</th><th>Cena</th><th>Provera</th></tr>
          </thead>
          <tbody>
            <tr v-for="r in pregled" :key="r.red">
              <td class="table-naslov">
                {{ r.naziv_jela }}
                <p class="napomena">Red {{ r.red }}, {{ r.tip }}{{ r.stalna_ponuda === true ? ', stalna ponuda' : '' }}</p>
              </td>
              <td class="price-cell">{{ typeof r.cena === 'number' ? formatCena(r.cena) : r.cena }}</td>
              <td class="table-ceo-red" :class="{ greska: r.greska }">{{ provera(r) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="Object.keys(errors).length" class="greska razdvoj">Uvoz nije uspeo. Učitaj fajl ponovo.</p>
      <div class="akcije">
        <button type="button" class="dugme dugme-glavno" :disabled="processing || !zaUvoz.length" @click="potvrdiUvoz">Uvezi ({{ zaUvoz.length }})</button>
        <button type="button" class="dugme" @click="otvoriUvoz">Drugi fajl</button>
      </div>
    </template>
  </Modal>
</template>

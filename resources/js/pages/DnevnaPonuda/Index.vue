<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import StatusOznaka from '@/components/StatusOznaka.vue'
import { danUNedelji, formatCena, formatDatum } from '@/lib/format'
import { poVrstama } from '@/lib/vrste'
import { useDnevnaPonudaForm } from '@/composables/useDnevnaPonudaForm'
import { store, update, destroy } from '@/actions/App/Http/Controllers/DnevnaPonudaController'

const pretraga = ref('')

const filtriranaJela = computed(() => {
  const upit = pretraga.value.trim().toLowerCase()
  if (!upit) return props.jelos
  return props.jelos.filter((j) => j.naziv_jela.toLowerCase().includes(upit))
})

const props = defineProps({ ponude: Array, jelos: Array, title: String })

const vrste = computed(() => poVrstama(props.jelos))
const izabranaVrsta = ref(null)

// Pretraga ide kroz sve vrste, da jelo ne ostane sakriveno iza izabranog filtera.
const vrsteZaIzbor = computed(() =>
  poVrstama(filtriranaJela.value).filter((v) => pretraga.value.trim() || izabranaVrsta.value === null || v.tip === izabranaVrsta.value),
)

// Jelo koje je izabrano za taj dan sigurno ga ima, pa se ovde ne nudi.
const stalnaJela = computed(() => poVrstama(props.jelos.filter((jelo) => jelo.stalna && !isSelected(jelo.id))))

const showModal = ref(false)
const editing = ref(null)

const showView = ref(false)
const viewingPonuda = ref(null)

const { form, toggleJelo, toggleIzuzeto, isSelected, selected, reset } = useDnevnaPonudaForm()

const izabranaJela = computed(() => props.jelos.filter((jelo) => isSelected(jelo.id)))

const specijalitetId = computed({
  get: () => form.jela.find((jelo) => jelo.specijalitet)?.id ?? null,
  set: (id) => form.jela.forEach((jelo) => (jelo.specijalitet = jelo.id === id)),
})

function pocistiFiltere() {
  pretraga.value = ''
  izabranaVrsta.value = null
}

function openCreate() {
  editing.value = null
  pocistiFiltere()
  reset({ datum: '', aktivna: true, jela: [], izuzeta: [] })
  showModal.value = true
}

function openEdit(ponuda) {
  editing.value = ponuda
  pocistiFiltere()
  reset({
    datum: ponuda.datum,
    aktivna: ponuda.aktivna,
    jela: ponuda.jelos.map((j) => ({
      id: j.id,
      cena: j.pivot.cena,
      kolicina_dostupna: j.pivot.kolicina_dostupna,
      specijalitet: !!j.pivot.specijalitet,
    })),
    izuzeta: ponuda.izuzeta_jela.map((j) => j.id),
  })
  showModal.value = true
}

function jelaPonude(ponuda) {
  return poVrstama((ponuda?.jelos ?? []).map((jelo) => ({ ...jelo, tip: jelo.tip_jela?.naziv_tipa })))
}

function brojIzabranih(jela) {
  return jela.filter((jelo) => isSelected(jelo.id)).length
}

function openView(ponuda) {
  viewingPonuda.value = ponuda
  showView.value = true
}

function close() {
  showModal.value = false
}

function closeView() {
  showView.value = false
}

function submit() {
  const action = editing.value ? update(editing.value.id) : store()
  form.submit(action, { onSuccess: close })
}

function obrisi(ponuda) {
  if (confirm(`Obrisati ponudu za ${formatDatum(ponuda.datum)}?`)) {
    router.delete(destroy(ponuda.id).url)
  }
}
</script>

<template>
  <div class="akcije razdvoj">
    <button type="button" class="dugme dugme-glavno" @click="openCreate">Nova ponuda</button>
  </div>

  <p v-if="!ponude.length" class="prazno">Još uvek nema dnevnih ponuda.</p>
  <table v-else class="table">
    <thead>
      <tr>
        <th>Datum</th>
        <th>Sadržaj</th>
        <th>Status</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="ponuda in ponude" :key="ponuda.id">
        <td class="table-naslov">{{ danUNedelji(ponuda.datum) }}, {{ formatDatum(ponuda.datum) }}</td>
        <td class="table-ceo-red">
          {{ jelaPonude(ponuda).map((v) => `${v.naziv}: ${v.jela.length}`).join(', ') }}
          <p v-if="ponuda.izuzeta_jela.length" class="napomena">
            Nema: {{ ponuda.izuzeta_jela.map((jelo) => jelo.naziv_jela).join(', ') }}
          </p>
        </td>
        <td><StatusOznaka :naziv="ponuda.aktivna ? 'Aktivna' : 'Neaktivna'" /></td>
        <td class="akcije-celija">
          <div class="akcije">
            <button type="button" class="dugme" @click="openView(ponuda)">Pregled</button>
            <button type="button" class="dugme" @click="openEdit(ponuda)">Izmeni</button>
            <button type="button" class="dugme dugme-opasno" @click="obrisi(ponuda)">Obriši</button>
          </div>
        </td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showView" @close="closeView">
    <h2 class="section-heading">Jela za {{ formatDatum(viewingPonuda?.datum) }}</h2>
    <template v-for="vrsta in jelaPonude(viewingPonuda)" :key="vrsta.tip">
      <h3 class="podnaslov">{{ vrsta.naziv }}</h3>
      <ul class="stavke">
        <li v-for="jelo in vrsta.jela" :key="jelo.id">
          <span>
            {{ jelo.naziv_jela }}
            <span v-if="jelo.pivot.specijalitet" class="status">Specijalitet dana</span>
            <template v-if="jelo.pivot.kolicina_dostupna !== null">(dostupno: {{ jelo.pivot.kolicina_dostupna }})</template>
          </span>
          <span class="price-cell">{{ formatCena(jelo.pivot.cena) }}</span>
        </li>
      </ul>
    </template>
    <template v-if="viewingPonuda.izuzeta_jela.length">
      <h3 class="podnaslov">Nema iz stalne ponude</h3>
      <p class="razdvoj">{{ viewingPonuda.izuzeta_jela.map((jelo) => jelo.naziv_jela).join(', ') }}</p>
    </template>
    <div class="akcije">
      <button type="button" class="dugme" @click="closeView">Zatvori</button>
    </div>
  </Modal>

  <!-- Modal za kreiranje/izmenu -->
  <Modal :show="showModal" @close="close">
    <h2 class="section-heading">{{ editing ? 'Izmena dnevne ponude' : 'Nova dnevna ponuda' }}</h2>

    <form @submit.prevent="submit">
      <div class="polje">
        <label for="ponuda-datum">Datum</label>
        <input id="ponuda-datum" type="date" v-model="form.datum" />
        <p v-if="form.errors.datum" class="greska">{{ form.errors.datum }}</p>
      </div>

      <label class="izbor razdvoj"><input type="checkbox" v-model="form.aktivna" /> Aktivna ponuda</label>

      <div class="polje">
        <label for="ponuda-pretraga">Jela (izabrano: {{ form.jela.length }})</label>
        <input id="ponuda-pretraga" type="search" v-model="pretraga" placeholder="Pretraži jela" @keydown.enter.prevent />
      </div>
      <div class="vrste">
        <button type="button" class="dugme" :aria-pressed="izabranaVrsta === null" @click="izabranaVrsta = null">Sve</button>
        <button
          v-for="vrsta in vrste"
          :key="vrsta.tip"
          type="button"
          class="dugme"
          :aria-pressed="izabranaVrsta === vrsta.tip"
          @click="izabranaVrsta = vrsta.tip"
        >
          {{ vrsta.naziv }}<template v-if="brojIzabranih(vrsta.jela)"> ({{ brojIzabranih(vrsta.jela) }})</template>
        </button>
      </div>
      <p v-if="filtriranaJela.length === 0" class="prazno razdvoj">Nema jela koja odgovaraju pretrazi.</p>
      <div v-else class="menu-picker">
        <fieldset v-for="vrsta in vrsteZaIzbor" :key="vrsta.tip">
          <legend>{{ vrsta.naziv }} <span>izabrano: {{ brojIzabranih(vrsta.jela) }}</span></legend>
          <label v-for="jelo in vrsta.jela" :key="jelo.id" class="izbor">
            <input type="checkbox" :checked="isSelected(jelo.id)" @change="toggleJelo(jelo, $event.target.checked)" />
            <span>{{ jelo.naziv_jela }}</span>
            <span class="price-cell">{{ formatCena(jelo.cena) }}</span>
          </label>
        </fieldset>
      </div>
      <p v-if="form.errors.jela" class="greska razdvoj">{{ form.errors.jela }}</p>

      <div class="polje">
        <label for="ponuda-specijalitet">Specijalitet dana</label>
        <select id="ponuda-specijalitet" v-model="specijalitetId" :disabled="izabranaJela.length === 0">
          <option :value="null">Nema</option>
          <option v-for="jelo in izabranaJela" :key="jelo.id" :value="jelo.id">{{ jelo.naziv_jela }}</option>
        </select>
        <p class="napomena">Ulazi samo u combo obroke kojima je specijalitet dozvoljen.</p>
      </div>

      <details v-if="stalnaJela.length" class="razdvoj nema-danas">
        <summary>Čega nema iz stalne ponude? ({{ form.izuzeta.length || 'ima svega' }})</summary>
        <p class="napomena">Klikni na ono čega tog dana nema. Neće biti ni na meniju ni u combo obrocima.</p>
        <div v-for="vrsta in stalnaJela" :key="vrsta.tip" role="group" :aria-label="vrsta.naziv">
          <span class="polje-naziv">{{ vrsta.naziv }}</span>
          <button
            v-for="jelo in vrsta.jela"
            :key="jelo.id"
            type="button"
            :aria-pressed="form.izuzeta.includes(jelo.id)"
            @click="toggleIzuzeto(jelo.id)"
          >
            {{ jelo.naziv_jela }}
          </button>
        </div>
      </details>

      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno" :disabled="form.processing">Sačuvaj</button>
        <button type="button" class="dugme" @click="close">Otkaži</button>
      </div>
    </form>
  </Modal>
</template>

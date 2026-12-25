<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Modal from '@/components/Modal.vue'
import StatusOznaka from '@/components/StatusOznaka.vue'
import { danUNedelji, formatCena, formatDatum } from '@/lib/format'
import { useDnevnaPonudaForm } from '@/composables/useDnevnaPonudaForm'
import { store, update, destroy } from '@/actions/App/Http/Controllers/DnevnaPonudaController'

defineOptions({ layout: false })

const pretraga = ref('')

const filtriranaJela = computed(() => {
  const upit = pretraga.value.trim().toLowerCase()
  if (!upit) return props.jelos
  return props.jelos.filter((j) => j.naziv_jela.toLowerCase().includes(upit))
})

const props = defineProps({ ponude: Array, jelos: Array })

const showModal = ref(false)
const editing = ref(null)

const showView = ref(false)
const viewingPonuda = ref(null)

const { form, toggleJelo, isSelected, selected, reset } = useDnevnaPonudaForm()

function openCreate() {
  editing.value = null
  reset({ datum: '', aktivna: true, jela: [] })
  showModal.value = true
}

function openEdit(ponuda) {
  editing.value = ponuda
  reset({
    datum: ponuda.datum,
    aktivna: ponuda.aktivna,
    jela: ponuda.jelos.map((j) => ({
      id: j.id,
      cena: j.pivot.cena,
      kolicina_dostupna: j.pivot.kolicina_dostupna,
    })),
  })
  showModal.value = true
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
  <AppLayout title="Dnevne ponude">
    <div class="akcije razdvoj">
      <button type="button" class="dugme dugme-glavno" @click="openCreate">Nova ponuda</button>
    </div>

    <p v-if="!ponude.length" class="prazno">Još uvek nema dnevnih ponuda.</p>
    <table v-else class="table">
      <thead>
        <tr>
          <th>Datum</th>
          <th>Status</th>
          <th><span class="sr-only">Opcije</span></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="ponuda in ponude" :key="ponuda.id">
          <td class="table-naslov">{{ danUNedelji(ponuda.datum) }}, {{ formatDatum(ponuda.datum) }}</td>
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
      <ul class="stavke">
        <li v-for="jelo in viewingPonuda?.jelos ?? []" :key="jelo.id">
          <span>
            {{ jelo.naziv_jela }}
            <template v-if="jelo.pivot.kolicina_dostupna !== null">(dostupno: {{ jelo.pivot.kolicina_dostupna }})</template>
          </span>
          <span class="price-cell">{{ formatCena(jelo.pivot.cena) }}</span>
        </li>
      </ul>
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
        <p v-if="filtriranaJela.length === 0" class="prazno razdvoj">Nema jela koja odgovaraju pretrazi.</p>
        <div v-else class="menu-picker">
          <label v-for="jelo in filtriranaJela" :key="jelo.id" class="izbor">
            <input type="checkbox" :checked="isSelected(jelo.id)" @change="toggleJelo(jelo, $event.target.checked)" />
            <span>{{ jelo.naziv_jela }}</span>
            <span class="price-cell">{{ formatCena(jelo.cena) }}</span>
          </label>
        </div>
        <p v-if="form.errors.jela" class="greska razdvoj">{{ form.errors.jela }}</p>

        <div class="akcije">
          <button type="submit" class="dugme dugme-glavno" :disabled="form.processing">Sačuvaj</button>
          <button type="button" class="dugme" @click="close">Otkaži</button>
        </div>
      </form>
    </Modal>
  </AppLayout>
</template>

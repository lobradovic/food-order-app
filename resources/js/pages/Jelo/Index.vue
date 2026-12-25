<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import { formatCena } from '@/lib/format'
import { store, update, destroy } from '@/actions/App/Http/Controllers/JeloController'

const props = defineProps({ jela: Array, title: String, tipovi:Array })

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

function obrisi(jelo) {
  if (confirm(`Obrisati jelo "${jelo.naziv_jela}"?`)) {
    router.delete(destroy(jelo.id).url)
  }
}
</script>


<template>
  <div class="akcije razdvoj">
    <button type="button" class="dugme dugme-glavno" @click="openCreate">Novo jelo</button>
  </div>

  <p v-if="!jela.length" class="prazno">Još uvek nema jela.</p>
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
      <tr v-for="jelo in jela" :key="jelo.id">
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
</template>

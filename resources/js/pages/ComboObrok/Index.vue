<script setup>
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import StatusOznaka from '@/components/StatusOznaka.vue'
import { formatCena } from '@/lib/format'
import { opisDela } from '@/lib/vrste'
import { store, update, destroy } from '@/actions/App/Http/Controllers/ComboObrokController'

defineProps({ obroci: Array, tipovi: Array, title: String })

const NAJVISE_DELOVA = 10

const showModal = ref(false)
const editing = ref(null)

const form = useForm({
  naziv: '',
  opis: '',
  cena: null,
  aktivan: true,
  dozvoljen_specijalitet: false,
  delovi: [],
})

const greskaDelova = computed(() => Object.entries(form.errors).find(([polje]) => polje.startsWith('delovi'))?.[1])

function noviDeo() {
  return { tip_jela_id: '', porcija: 1 }
}

function otvori(obrok) {
  editing.value = obrok
  form.naziv = obrok?.naziv ?? ''
  form.opis = obrok?.opis ?? ''
  form.cena = obrok ? Number(obrok.cena) : null
  form.aktivan = obrok?.aktivan ?? true
  form.dozvoljen_specijalitet = obrok?.dozvoljen_specijalitet ?? false
  form.delovi = obrok?.delovi.map(({ tip_jela_id, porcija }) => ({ tip_jela_id, porcija })) ?? [noviDeo()]
  form.clearErrors()
  showModal.value = true
}

function close() {
  showModal.value = false
}

function submit() {
  form.submit(editing.value ? update(editing.value.id) : store(), { onSuccess: close })
}

function obrisi(obrok) {
  if (confirm(`Obrisati combo obrok "${obrok.naziv}"?`)) {
    router.delete(destroy(obrok.id).url)
  }
}
</script>

<template>
  <div class="akcije razdvoj">
    <button type="button" class="dugme dugme-glavno" @click="otvori(null)">Novi combo obrok</button>
  </div>

  <p v-if="!obroci.length" class="prazno">Još uvek nema combo obroka.</p>
  <table v-else class="table">
    <thead>
      <tr>
        <th>Naziv</th>
        <th>Sastav</th>
        <th>Cena</th>
        <th>Specijalitet</th>
        <th>Status</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="obrok in obroci" :key="obrok.id">
        <td class="table-naslov">{{ obrok.naziv }}</td>
        <td class="table-ceo-red">
          {{ obrok.delovi.map((deo) => opisDela(deo.tip_jela.naziv_tipa, deo.porcija)).join(' + ') }}
          <p v-if="obrok.aktivan && obrok.nedostaje.length" class="greska">
            Danas nije na meniju, jer u ponudi nema: {{ obrok.nedostaje.join(', ').toLowerCase() }}.
          </p>
        </td>
        <td class="price-cell">{{ formatCena(obrok.cena) }}</td>
        <td data-oznaka="Specijalitet">{{ obrok.dozvoljen_specijalitet ? 'Dozvoljen' : 'Ne' }}</td>
        <td><StatusOznaka :naziv="obrok.aktivan ? 'Aktivan' : 'Neaktivan'" /></td>
        <td class="akcije-celija">
          <div class="akcije">
            <button type="button" class="dugme" @click="otvori(obrok)">Izmeni</button>
            <button type="button" class="dugme dugme-opasno" @click="obrisi(obrok)">Obriši</button>
          </div>
        </td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showModal" @close="close">
    <h2 class="section-heading">{{ editing ? 'Izmena combo obroka' : 'Novi combo obrok' }}</h2>

    <form @submit.prevent="submit">
      <div class="polje">
        <label for="combo-naziv">Naziv</label>
        <input id="combo-naziv" type="text" v-model="form.naziv" />
        <p v-if="form.errors.naziv" class="greska">{{ form.errors.naziv }}</p>
      </div>
      <div class="polje">
        <label for="combo-cena">Cena (RSD)</label>
        <input id="combo-cena" type="number" inputmode="numeric" v-model.number="form.cena" />
        <p v-if="form.errors.cena" class="greska">{{ form.errors.cena }}</p>
      </div>
      <div class="polje">
        <label for="combo-opis">Opis (opciono)</label>
        <textarea id="combo-opis" v-model="form.opis" rows="2"></textarea>
        <p v-if="form.errors.opis" class="greska">{{ form.errors.opis }}</p>
      </div>

      <h3 class="podnaslov">Sastav obroka</h3>
      <div v-for="(deo, i) in form.delovi" :key="i" class="combo-deo">
        <select v-model="deo.tip_jela_id" :aria-label="`Vrsta jela, deo ${i + 1}`">
          <option value="" disabled>Vrsta jela</option>
          <option v-for="tip in tipovi" :key="tip.id" :value="tip.id">{{ tip.naziv_tipa }}</option>
        </select>
        <select v-model="deo.porcija" :aria-label="`Porcija, deo ${i + 1}`">
          <option :value="1">Cela porcija</option>
          <option :value="0.5">Pola porcije</option>
        </select>
        <button type="button" class="btn-X" :aria-label="`Ukloni deo ${i + 1}`" @click="form.delovi.splice(i, 1)">&times;</button>
      </div>
      <p v-if="greskaDelova" class="greska">{{ greskaDelova }}</p>
      <div class="akcije razdvoj">
        <button type="button" class="dugme" :disabled="form.delovi.length >= NAJVISE_DELOVA" @click="form.delovi.push(noviDeo())">Dodaj deo</button>
      </div>

      <label class="izbor"><input type="checkbox" v-model="form.dozvoljen_specijalitet" /> Dozvoljen specijalitet dana</label>
      <label class="izbor razdvoj"><input type="checkbox" v-model="form.aktivan" /> Aktivan (vidi se na meniju)</label>

      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno" :disabled="form.processing">Sačuvaj</button>
        <button type="button" class="dugme" @click="close">Otkaži</button>
      </div>
    </form>
  </Modal>
</template>

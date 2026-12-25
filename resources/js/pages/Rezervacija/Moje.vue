<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import StatusOznaka from '@/components/StatusOznaka.vue'
import { formatCena, formatDatum } from '@/lib/format'
import { nazivTermina } from '@/lib/termin'

defineProps({ rezervacije: Array, title: String })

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
</script>


<template>
  <div v-if="rezervacije.length === 0" class="prazno">
    <p>Još uvek nemaš porudžbina.</p>
    <Link href="/" class="dugme dugme-glavno">Pogledaj meni</Link>
  </div>
  <table v-else class="table">
    <thead>
      <tr>
        <th>Datum</th>
        <th>Termin</th>
        <th>Ukupno</th>
        <th>Status</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="r in rezervacije" :key="r.id">
        <td class="table-naslov">{{ formatDatum(r.datum) }}</td>
        <td data-oznaka="Termin">{{ nazivTermina(r.termin) }}</td>
        <td class="price-cell">{{ formatCena(ukupno(r)) }}</td>
        <td><StatusOznaka :naziv="r.status?.naziv_statusa" /></td>
        <td class="akcije-celija">
          <div class="akcije"><button type="button" class="dugme" @click="otvoriDetalje(r)">Detalji</button></div>
        </td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showDetalji" @close="zatvoriDetalje">
    <h2 class="section-heading">Porudžbina, {{ formatDatum(viewing?.datum) }}</h2>

    <dl class="podaci">
      <dt>Termin</dt><dd>{{ nazivTermina(viewing?.termin) }}</dd>
      <dt>Adresa</dt><dd>{{ viewing?.adresa }}</dd>
      <template v-if="viewing?.napomena"><dt>Napomena</dt><dd>{{ viewing.napomena }}</dd></template>
      <dt>Status</dt><dd><StatusOznaka :naziv="viewing?.status?.naziv_statusa" /></dd>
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

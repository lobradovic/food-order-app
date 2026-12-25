<script setup>
import { router } from '@inertiajs/vue3'
import StatusOznaka from '@/components/StatusOznaka.vue'
import { promeniStatus } from '@/actions/App/Http/Controllers/FirmaController'

defineProps({ firme: Array, title: String })

const NAZIVI_STATUSA = {
  na_cekanju: 'Na čekanju',
  odobrena: 'Odobrena',
  blokirana: 'Blokirana',
}

function izmeniStatus(firma, status) {
  if (status === 'blokirana' && !confirm(`Blokirati firmu "${firma.naziv}"? Njeni nalozi neće moći da poručuju.`)) {
    return
  }

  const action = promeniStatus(firma.id)
  router.visit(action.url, {
    method: action.method,
    data: { status },
    preserveScroll: true,
  })
}
</script>


<template>
  <table v-if="firme.length" class="table table-siroka">
    <thead>
      <tr>
        <th>Naziv</th>
        <th>PIB</th>
        <th>Matični broj</th>
        <th>Kontakt</th>
        <th>Administrator</th>
        <th>Status</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="f in firme" :key="f.id">
        <td class="table-naslov">{{ f.naziv }}</td>
        <td data-oznaka="PIB" class="brojevi">{{ f.pib }}</td>
        <td data-oznaka="Matični broj" class="brojevi">{{ f.maticni_broj }}</td>
        <td data-oznaka="Kontakt"><div>{{ f.email }}<br>{{ f.adresa }}</div></td>
        <td data-oznaka="Administrator">
          <div>
            <div v-for="a in f.administratori" :key="a.id">{{ a.name }}<br>{{ a.email }}</div>
          </div>
        </td>
        <td data-oznaka="Status"><StatusOznaka :naziv="NAZIVI_STATUSA[f.status]" /></td>
        <td>
          <div class="akcije">
            <button v-if="f.status !== 'odobrena'" type="button" class="dugme dugme-glavno" @click="izmeniStatus(f, 'odobrena')">Odobri</button>
            <button v-if="f.status !== 'blokirana'" type="button" class="dugme dugme-opasno" @click="izmeniStatus(f, 'blokirana')">Blokiraj</button>
          </div>
        </td>
      </tr>
    </tbody>
  </table>

  <p v-else class="prazno">Još uvek nema registrovanih firmi.</p>
</template>

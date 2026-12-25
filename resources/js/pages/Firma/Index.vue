<script setup>
import { router } from '@inertiajs/vue3'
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
  <table v-if="firme.length" class="table">
    <thead>
      <tr>
        <th>Naziv</th>
        <th>PIB</th>
        <th>Matični broj</th>
        <th>Email</th>
        <th>Adresa</th>
        <th>Administrator</th>
        <th>Status</th>
        <th>Opcije</th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="f in firme" :key="f.id">
        <td>{{ f.naziv }}</td>
        <td>{{ f.pib }}</td>
        <td>{{ f.maticni_broj }}</td>
        <td>{{ f.email }}</td>
        <td>{{ f.adresa }}</td>
        <td>
          <div v-for="a in f.administratori" :key="a.id">{{ a.name }} ({{ a.email }})</div>
        </td>
        <td>{{ NAZIVI_STATUSA[f.status] }}</td>
        <td>
          <button v-if="f.status !== 'odobrena'" class="dugme" @click="izmeniStatus(f, 'odobrena')">Odobri</button>
          <button v-if="f.status !== 'blokirana'" class="dugme" @click="izmeniStatus(f, 'blokirana')">Blokiraj</button>
        </td>
      </tr>
    </tbody>
  </table>

  <p v-else>Još uvek nema registrovanih firmi.</p>
</template>

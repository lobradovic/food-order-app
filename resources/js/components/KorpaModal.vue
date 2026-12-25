<script setup>
import { ref, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import { useCartStore } from '@/stores/cart'
import { store as rezervacijaStore } from '@/actions/App/Http/Controllers/RezervacijaController'

const props = defineProps({ show: Boolean })
const emit = defineEmits(['close'])

const cart = useCartStore()
const page = usePage()
const firma = computed(() => page.props.auth?.user?.firma ?? null)
const isFirmaAdmin = computed(() => page.props.auth?.user?.role?.naziv_role === 'Firma admin')

const SVI_TERMINI = [9, 10, 11, 12, 13, 14,15,16,17,18,19,20,21,22,23,24,0,1,2,3,4,5,6,7,8]

const dostupniTermini = computed(() => {
  const sada = new Date()
  return SVI_TERMINI.filter((t) => {
    const krajnjiRok = new Date()
    krajnjiRok.setHours(t - 1, 0, 0, 0)
    return sada < krajnjiRok
  })
})

const form = ref({ termin: '', adresa: '', napomena: '' })
const errors = ref({})
const processing = ref(false)

function posalji() {
  processing.value = true
  const action = rezervacijaStore()

  router.visit(action.url, {
    method: action.method,
    data: {
      termin: form.value.termin,
      adresa: form.value.adresa,
      napomena: form.value.napomena,
      stavke: cart.items.map((i) => ({ jelo_id: i.jeloId, kolicina: i.kolicina })),
    },
    onSuccess: () => {
      cart.isprazni()
      form.value = { termin: '', adresa: '', napomena: '' }
      processing.value = false
      emit('close')
    },
    onError: (e) => {
      errors.value = e
      processing.value = false
    },
  })
}
</script>

<template>
  <Modal :show="show" @close="emit('close')">
    <h2 class="section-heading">Korpa</h2>

    <div v-if="cart.items.length === 0">
      <p>Korpa je prazna.</p>
    </div>

    <div v-else>
      <table class="table razdvoj">
        <thead>
          <tr>
            <th>Jelo</th>
            <th>Cena</th>
            <th>Kol.</th>
            <th>Ukupno</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in cart.items" :key="item.jeloId">
            <td>{{ item.nazivJela }}</td>
            <td class="price-cell">{{ item.cena }} RSD</td>
            <td>
              <input
                type="number"
                min="1"
                :value="item.kolicina"
                @change="cart.setKolicina(item.jeloId, +$event.target.value)"
                style="width: 4em;"
              />
            </td>
            <td class="price-cell">{{ item.cena * item.kolicina }} RSD</td>

            <td><button class="btn-X" aria-label="Zatvori" @click="cart.ukloni(item.jeloId)">&times;</button></td>
          </tr>
        </tbody>
      </table>

      <p class="razdvoj"><strong>Ukupno: <span class="price-cell">{{ cart.ukupnaCena }} RSD</span></strong></p>

      <h3 style="margin-bottom: .5em;">Podaci za dostavu</h3>
      <form @submit.prevent="posalji">
        <template v-if="firma">
          <p class="razdvoj">Isporuka na adresu firme: <strong>{{ firma.adresa }}</strong></p>
          <div v-if="isFirmaAdmin" class="razdvoj">
            <label>Druga adresa (opciono)</label><br>
            <input type="text" v-model="form.adresa" style="width: 100%;" />
            <div v-if="errors.adresa" style="color:var(--maroon)">{{ errors.adresa }}</div>
          </div>
        </template>
        <template v-else>
          <div class="razdvoj">
            <label>Termin isporuke</label><br>
            <select v-model="form.termin">
              <option value="" disabled>Izaberi termin</option>
              <option v-for="t in dostupniTermini" :key="t" :value="t">{{ t }}:00</option>
            </select>
            <div v-if="dostupniTermini.length === 0" style="color:var(--maroon)">
              Nema više dostupnih termina za danas.
            </div>
            <div v-if="errors.termin" style="color:var(--maroon)">{{ errors.termin }}</div>
          </div>

          <div class="razdvoj">
            <label>Adresa</label><br>
            <input type="text" v-model="form.adresa" style="width: 100%;" />
            <div v-if="errors.adresa" style="color:var(--maroon)">{{ errors.adresa }}</div>
          </div>
        </template>

        <div class="razdvoj">
          <label>Napomena (opciono)</label><br>
          <textarea v-model="form.napomena" rows="3" style="width: 100%;"></textarea>
          <div v-if="errors.napomena" style="color:var(--maroon)">{{ errors.napomena }}</div>
        </div>

        <div v-if="errors.firma" class="razdvoj" style="color:var(--maroon)">{{ errors.firma }}</div>
        <div style="display:flex; gap:1em;">
          <button type="submit" class="dugme" :disabled="processing || (!firma && dostupniTermini.length === 0)">
            Pošalji porudžbinu
          </button>
          <button type="button" class="dugme" @click="emit('close')">Zatvori</button>
        </div>
      </form>
    </div>
  </Modal>
</template>
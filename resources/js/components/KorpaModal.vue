<script setup>
import { ref, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import KolicinaKontrola from '@/components/KolicinaKontrola.vue'
import { formatCena } from '@/lib/format'
import { kljucStavke, useCartStore } from '@/stores/cart'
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
const greskaStavki = computed(() => Object.entries(errors.value).find(([polje]) => polje.startsWith('stavke'))?.[1])

function posalji() {
  processing.value = true
  const action = rezervacijaStore()

  router.visit(action.url, {
    method: action.method,
    data: {
      termin: form.value.termin,
      adresa: form.value.adresa,
      napomena: form.value.napomena,
      stavke: cart.zaSlanje,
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

    <p v-if="cart.items.length === 0" class="prazno">Korpa je prazna.</p>

    <template v-else>
      <ul class="korpa-stavke">
        <li v-for="item in cart.items" :key="kljucStavke(item)">
          <div>
            <strong>{{ item.nazivJela }}</strong>
            <p v-if="item.sastav" class="sastav">{{ item.sastav }}</p>
          </div>
          <button type="button" class="btn-X" :aria-label="`Ukloni: ${item.nazivJela}`" @click="cart.ukloni(item)">&times;</button>
          <KolicinaKontrola :stavka="item" />
          <span class="price-cell">{{ formatCena(item.cena * item.kolicina) }}</span>
        </li>
      </ul>

      <p class="ukupno"><span>Ukupno</span> <span class="price-cell">{{ formatCena(cart.ukupnaCena) }}</span></p>

      <h3 class="podnaslov">Podaci za dostavu</h3>
      <form @submit.prevent="posalji">
        <template v-if="firma">
          <p>Isporuka na adresu firme: <strong>{{ firma.adresa }}</strong></p>
          <div v-if="isFirmaAdmin" class="polje">
            <label for="korpa-modal-adresa">Druga adresa (opciono)</label>
            <input id="korpa-modal-adresa" type="text" v-model="form.adresa" />
            <p v-if="errors.adresa" class="greska">{{ errors.adresa }}</p>
          </div>
        </template>
        <template v-else>
          <div class="polje">
            <label for="korpa-modal-termin">Termin isporuke</label>
            <select id="korpa-modal-termin" v-model="form.termin">
              <option value="" disabled>Izaberi termin</option>
              <option v-for="t in dostupniTermini" :key="t" :value="t">{{ t }}:00</option>
            </select>
            <p v-if="dostupniTermini.length === 0" class="greska">Nema više dostupnih termina za danas.</p>
            <p v-if="errors.termin" class="greska">{{ errors.termin }}</p>
          </div>

          <div class="polje">
            <label for="korpa-modal-adresa">Adresa</label>
            <input id="korpa-modal-adresa" type="text" autocomplete="street-address" v-model="form.adresa" />
            <p v-if="errors.adresa" class="greska">{{ errors.adresa }}</p>
          </div>
        </template>

        <div class="polje">
          <label for="korpa-modal-napomena">Napomena (opciono)</label>
          <textarea id="korpa-modal-napomena" v-model="form.napomena" rows="3"></textarea>
          <p v-if="errors.napomena" class="greska">{{ errors.napomena }}</p>
        </div>

        <p v-if="greskaStavki" class="greska razdvoj">{{ greskaStavki }}</p>
        <p v-if="errors.firma" class="greska razdvoj">{{ errors.firma }}</p>
        <div class="akcije">
          <button type="submit" class="dugme dugme-glavno" :disabled="processing || (!firma && dostupniTermini.length === 0)">
            Pošalji porudžbinu
          </button>
          <button type="button" class="dugme" @click="emit('close')">Nastavi izbor</button>
        </div>
      </form>
    </template>
  </Modal>
</template>

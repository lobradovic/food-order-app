<script setup>
import { ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import Modal from '@/components/Modal.vue'
import { formatCena } from '@/lib/format'
import { useCartStore } from '@/stores/cart'

const props = defineProps({ obrok: Object })
const emit = defineEmits(['close'])

const cart = useCartStore()
const izbor = ref({})

// Deo koji ima samo jedno jelo odmah je izabran.
watch(
  () => props.obrok,
  (obrok) => {
    izbor.value = Object.fromEntries((obrok?.delovi ?? []).map((deo) => [deo.id, deo.jela.length === 1 ? deo.jela[0].id : '']))
  },
)

function dodaj() {
  cart.dodaj({
    jeloId: null,
    comboId: props.obrok.id,
    delovi: { ...izbor.value },
    sastav: props.obrok.delovi
      .map((deo) => (deo.porcija === 0.5 ? '½ ' : '') + deo.jela.find((jelo) => jelo.id === izbor.value[deo.id]).naziv_jela)
      .join(', '),
    nazivJela: props.obrok.naziv,
    cena: props.obrok.cena,
  })
  toast.success(`${props.obrok.naziv} je u korpi.`)
  emit('close')
}
</script>

<template>
  <Modal :show="!!obrok" @close="emit('close')">
    <h2 class="section-heading">{{ obrok.naziv }}</h2>

    <form @submit.prevent="dodaj">
      <div v-for="deo in obrok.delovi" :key="deo.id" class="polje">
        <label :for="`combo-deo-${deo.id}`">{{ deo.tip }}{{ deo.porcija === 0.5 ? ' (pola porcije)' : '' }}</label>
        <select :id="`combo-deo-${deo.id}`" v-model="izbor[deo.id]" required>
          <option value="" disabled>Izaberi</option>
          <option v-for="jelo in deo.jela" :key="jelo.id" :value="jelo.id">{{ jelo.naziv_jela }}</option>
        </select>
      </div>

      <p class="ukupno"><span>Cena</span> <span class="price-cell">{{ formatCena(obrok.cena) }}</span></p>

      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno">Dodaj u korpu</button>
        <button type="button" class="dugme" @click="emit('close')">Otkaži</button>
      </div>
    </form>
  </Modal>
</template>

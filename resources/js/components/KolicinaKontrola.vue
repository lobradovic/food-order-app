<script setup>
import { useCartStore } from '@/stores/cart'

const props = defineProps({ stavka: Object })
const cart = useCartStore()

function smanji() {
  if (props.stavka.kolicina > 1) {
    cart.setKolicina(props.stavka.jeloId, props.stavka.kolicina - 1)
  } else {
    cart.ukloni(props.stavka.jeloId)
  }
}

function upisi(event) {
  cart.setKolicina(props.stavka.jeloId, Math.floor(+event.target.value) || 1)
  event.target.value = props.stavka.kolicina
}
</script>

<template>
  <div class="kolicina" role="group" :aria-label="`Količina: ${stavka.nazivJela}`">
    <button type="button" aria-label="Smanji" @click="smanji">&minus;</button>
    <input type="number" min="1" inputmode="numeric" aria-label="Količina" :value="stavka.kolicina" @change="upisi" />
    <button type="button" aria-label="Povećaj" @click="cart.setKolicina(stavka.jeloId, stavka.kolicina + 1)">+</button>
  </div>
</template>

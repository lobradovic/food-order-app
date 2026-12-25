<script setup>
import { computed } from 'vue'
import KolicinaKontrola from '@/components/KolicinaKontrola.vue'
import { formatCena } from '@/lib/format'
import { useCartStore } from '@/stores/cart'

const props = defineProps({ jelo: Object })
const emit = defineEmits(['dodaj'])

const cart = useCartStore()
const uKorpi = computed(() => cart.items.find((i) => i.jeloId === props.jelo.id))
</script>

<template>
  <article class="menuItem">
    <div>
      <h3>{{ jelo.naziv_jela }}</h3>
      <p v-if="jelo.opis" class="opis">{{ jelo.opis }}</p>
    </div>
    <div class="menuItem-dno">
      <span class="price-cell">{{ formatCena(jelo.cena) }}</span>
      <KolicinaKontrola v-if="uKorpi" :stavka="uKorpi" />
      <button v-else type="button" class="dugme dugme-glavno" @click="emit('dodaj', jelo)">Dodaj u korpu</button>
    </div>
  </article>
</template>

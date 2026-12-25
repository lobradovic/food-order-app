<script setup>
import { computed } from 'vue'
import KolicinaKontrola from '@/components/KolicinaKontrola.vue'
import { formatCena } from '@/lib/format'
import { useCartStore } from '@/stores/cart'

const props = defineProps({ jelo: Object })
const emit = defineEmits(['dodaj'])

const cart = useCartStore()
const uKorpi = computed(() => cart.items.find((i) => !i.comboId && i.jeloId === props.jelo.id))
</script>

<template>
  <article class="menuItem">
    <div>
      <span v-if="jelo.specijalitet" class="status">Specijalitet dana</span>
      <h4>{{ jelo.naziv_jela }}</h4>
      <p v-if="jelo.opis" class="opis">{{ jelo.opis }}</p>
    </div>
    <div class="menuItem-dno">
      <span class="price-cell">{{ formatCena(jelo.cena) }}</span>
      <KolicinaKontrola v-if="uKorpi" :stavka="uKorpi" />
      <button v-else type="button" class="dugme dugme-glavno" @click="emit('dodaj', jelo)">Dodaj u korpu</button>
    </div>
  </article>
</template>

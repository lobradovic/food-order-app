<script setup>
  import { ref, computed } from 'vue'
  import { usePage } from '@inertiajs/vue3'
  import { toast } from 'vue-sonner'
  import { useCartStore } from '@/stores/cart'
  import KorpaModal from '@/components/KorpaModal.vue'

  const props = defineProps({ ponuda: Array, title: String })
  const page = usePage()
  const isLoggedIn = computed(() => !!page.props.auth?.user)
  const cart = useCartStore()

  const dnevnaJela = computed(() => props.ponuda.filter((j) => j.izvor === 'dnevna'))
  // Jelo koje je danas u dnevnoj ponudi naplaćuje se po dnevnoj ceni, pa ga ne prikazujemo i po stalnoj.
  const stalnaJela = computed(() => {
    const naDnevnoj = new Set(dnevnaJela.value.map((j) => j.id))
    return props.ponuda.filter((j) => j.izvor === 'stalna' && !naDnevnoj.has(j.id))
  })

  const showKorpa = ref(false)

  function dodajUKorpu(jelo)
  {
    if (!isLoggedIn.value) {
      toast.error('Morate biti prijavljeni da biste poručili.')
      return
    }
    cart.dodaj({
      jeloId: jelo.id,
      nazivJela: jelo.naziv_jela,
      cena: jelo.cena,
      tipObroka: null,
      salata: null,
      pecivo: null,
      corba: null,
      kolac: null,
    })
  }
</script>

<template>
  <div v-if="dnevnaJela.length > 0" class="razdvoj">
    <h2 class="section-heading">Dnevna ponuda</h2>
    <div class="menu razdvoj">
      <div class="menuItem fix-height" v-for="jelo in dnevnaJela" :key="jelo.id">
        <div>
          <strong>{{ jelo.naziv_jela }}</strong>
          <p class="opis">{{ jelo.opis }}</p>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center;">
          <span class="price-cell">{{ jelo.cena }} RSD</span>
          <button class="dugme" @click="dodajUKorpu(jelo)">Dodaj u korpu</button>
        </div>
      </div>
    </div>
  </div>

  <div>
    <h2 class="section-heading">Stalna ponuda</h2>
    <div class="menu">
<div class="menuItem fix-height" v-for="jelo in stalnaJela" :key="jelo.id">
  <div>
    <strong>{{ jelo.naziv_jela }}</strong>
    <p class="opis">{{ jelo.opis }}</p>
  </div>
  <div style="display:flex; justify-content:space-between; align-items:center;">
    <span class="price-cell">{{ jelo.cena }} RSD</span>
    <button class="dugme" @click="dodajUKorpu(jelo)">Dodaj u korpu</button>
  </div>
</div>
    </div>
  </div>
    <button v-if="cart.brojStavki > 0" class="dugme sticky-cart-btn" @click="showKorpa = true">Završi porudžbinu ({{ cart.brojStavki }}) — {{ cart.ukupnaCena }} RSD</button>
    <KorpaModal :show="showKorpa" @close="showKorpa = false" />
</template>
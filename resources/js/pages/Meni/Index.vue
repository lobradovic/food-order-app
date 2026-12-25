<script setup>
  import { ref, computed } from 'vue'
  import { usePage } from '@inertiajs/vue3'
  import { toast } from 'vue-sonner'
  import { useCartStore } from '@/stores/cart'
  import JeloKartica from '@/components/JeloKartica.vue'
  import KorpaModal from '@/components/KorpaModal.vue'
  import { formatCena } from '@/lib/format'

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

  const vrste = computed(() => [...new Set(stalnaJela.value.map((j) => j.tip ?? 'Ostalo'))])
  const izabranaVrsta = ref(null)
  const prikazanaJela = computed(() =>
    izabranaVrsta.value === null
      ? stalnaJela.value
      : stalnaJela.value.filter((j) => (j.tip ?? 'Ostalo') === izabranaVrsta.value),
  )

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
  <section v-if="dnevnaJela.length > 0" class="dnevna-ponuda">
    <h2 class="section-heading">Dnevna ponuda</h2>
    <div class="menu">
      <JeloKartica v-for="jelo in dnevnaJela" :key="jelo.id" :jelo="jelo" @dodaj="dodajUKorpu" />
    </div>
  </section>

  <section>
    <h2 class="section-heading">Stalna ponuda</h2>
    <div v-if="vrste.length > 1" class="vrste">
      <button type="button" class="dugme" :aria-pressed="izabranaVrsta === null" @click="izabranaVrsta = null">Sve</button>
      <button
        v-for="vrsta in vrste"
        :key="vrsta"
        type="button"
        class="dugme"
        :aria-pressed="izabranaVrsta === vrsta"
        @click="izabranaVrsta = vrsta"
      >
        {{ vrsta }}
      </button>
    </div>
    <div v-if="stalnaJela.length > 0" class="menu">
      <JeloKartica v-for="jelo in prikazanaJela" :key="jelo.id" :jelo="jelo" @dodaj="dodajUKorpu" />
    </div>
    <p v-else class="prazno">Stalna ponuda je trenutno prazna.</p>
  </section>

  <button v-if="cart.brojStavki > 0" type="button" class="dugme dugme-glavno sticky-cart-btn" @click="showKorpa = true">
    <span class="cart-badge">{{ cart.brojStavki }}</span>
    Završi porudžbinu
    <span class="price-cell">{{ formatCena(cart.ukupnaCena) }}</span>
  </button>
  <KorpaModal :show="showKorpa" @close="showKorpa = false" />
</template>

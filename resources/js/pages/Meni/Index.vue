<script setup>
  import { ref, computed } from 'vue'
  import { usePage } from '@inertiajs/vue3'
  import { toast } from 'vue-sonner'
  import { useCartStore } from '@/stores/cart'
  import ComboModal from '@/components/ComboModal.vue'
  import JeloKartica from '@/components/JeloKartica.vue'
  import KorpaModal from '@/components/KorpaModal.vue'
  import { formatCena } from '@/lib/format'
  import { opisDela, poVrstama } from '@/lib/vrste'

  const props = defineProps({ ponuda: Array, comboObroci: Array, title: String })
  const page = usePage()
  const isLoggedIn = computed(() => !!page.props.auth?.user)
  const cart = useCartStore()

  const dnevnaJela = computed(() => props.ponuda.filter((j) => j.izvor === 'dnevna'))
  const stalnaJela = computed(() => props.ponuda.filter((j) => j.izvor === 'stalna'))

  const dnevneVrste = computed(() => poVrstama(dnevnaJela.value))
  const vrste = computed(() => poVrstama(stalnaJela.value))
  const izabranaVrsta = ref(null)
  const prikazaneVrste = computed(() =>
    izabranaVrsta.value === null ? vrste.value : vrste.value.filter((v) => v.tip === izabranaVrsta.value),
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
    })
  }

  const izabraniCombo = ref(null)

  function sastaviCombo(obrok)
  {
    if (!isLoggedIn.value) {
      toast.error('Morate biti prijavljeni da biste poručili.')
      return
    }
    izabraniCombo.value = obrok
  }
</script>


<template>
  <section v-if="dnevnaJela.length > 0" class="dnevna-ponuda">
    <h2 class="section-heading">Dnevna ponuda</h2>
    <div v-for="vrsta in dnevneVrste" :key="vrsta.tip" class="vrsta">
      <h3 class="podnaslov">{{ vrsta.naziv }}</h3>
      <div class="menu">
        <JeloKartica v-for="jelo in vrsta.jela" :key="jelo.id" :jelo="jelo" @dodaj="dodajUKorpu" />
      </div>
    </div>
  </section>

  <section v-if="comboObroci.length > 0" class="combo-ponuda">
    <h2 class="section-heading">Combo obroci</h2>
    <div class="menu">
      <article v-for="obrok in comboObroci" :key="obrok.id" class="menuItem">
        <div>
          <h4>{{ obrok.naziv }}</h4>
          <p v-if="obrok.opis" class="opis">{{ obrok.opis }}</p>
          <p class="opis">{{ obrok.delovi.map((deo) => opisDela(deo.tip, deo.porcija)).join(' + ') }}</p>
        </div>
        <div class="menuItem-dno">
          <span class="price-cell">{{ formatCena(obrok.cena) }}</span>
          <button type="button" class="dugme dugme-glavno" @click="sastaviCombo(obrok)">Sastavi obrok</button>
        </div>
      </article>
    </div>
  </section>

  <section>
    <h2 class="section-heading">Stalna ponuda</h2>
    <div v-if="vrste.length > 1" class="vrste">
      <button type="button" class="dugme" :aria-pressed="izabranaVrsta === null" @click="izabranaVrsta = null">Sve</button>
      <button
        v-for="vrsta in vrste"
        :key="vrsta.tip"
        type="button"
        class="dugme"
        :aria-pressed="izabranaVrsta === vrsta.tip"
        @click="izabranaVrsta = vrsta.tip"
      >
        {{ vrsta.naziv }}
      </button>
    </div>
    <div v-for="vrsta in prikazaneVrste" :key="vrsta.tip" class="vrsta">
      <h3 class="podnaslov">{{ vrsta.naziv }}</h3>
      <div class="menu">
        <JeloKartica v-for="jelo in vrsta.jela" :key="jelo.id" :jelo="jelo" @dodaj="dodajUKorpu" />
      </div>
    </div>
    <p v-if="stalnaJela.length === 0" class="prazno">Stalna ponuda je trenutno prazna.</p>
  </section>

  <button v-if="cart.brojStavki > 0" type="button" class="dugme dugme-glavno sticky-cart-btn" @click="showKorpa = true">
    <span class="cart-badge">{{ cart.brojStavki }}</span>
    Završi porudžbinu
    <span class="price-cell">{{ formatCena(cart.ukupnaCena) }}</span>
  </button>
  <ComboModal :obrok="izabraniCombo" @close="izabraniCombo = null" />
  <KorpaModal :show="showKorpa" @close="showKorpa = false" />
</template>

<script setup>
import { Link,router,usePage } from '@inertiajs/vue3'
import { computed,ref, onMounted,onUnmounted,watch } from 'vue'
import { useCartStore } from '@/stores/cart'
import { Toaster } from '@/components/ui/sonner'
defineProps({ title: { type: String, default: '' } })

const userId = computed(() => page.props.auth?.user?.id ?? null)
const cart = useCartStore()
const page = usePage();
const isLoggedIn = computed(() => !!page.props.auth?.user)
const isAdmin = computed(() => page.props.auth?.user?.role?.naziv_role === 'Admin');
const isFirmaAdmin = computed(() => page.props.auth?.user?.role?.naziv_role === 'Firma admin' && firma.value?.status === 'odobrena')
const firma = computed(() => page.props.auth?.user?.firma ?? null)
function logout() {
  router.post('/logout')
}

function redirectPavle()
{
  window.open('https://www.restoranpavle.com', '_blank')
}

const mobileMenuOpen = ref(false)

function toggleMobileMenu() {
  mobileMenuOpen.value = !mobileMenuOpen.value
}


let removeNavigateListener
onMounted(() => {
  removeNavigateListener = router.on('navigate', () => {
    mobileMenuOpen.value = false
  })
})
onUnmounted(() => removeNavigateListener?.())

watch(userId, (id) => cart.ucitajZaKorisnika(id), { immediate: true })
</script>

<template>
  <div class="template page-flex">
    <div class="topbar">
      <span>Restoran Pavle — admin panel</span>
      <span>{{ new Date().toLocaleDateString('sr-RS') }}</span>
    </div>

    <header class="navbar">
      <div>
        <div class="logo-main"><Link href="/"><img src="images/logo-black.png" alt="Logo"></Link></div>
      </div>
      
      <button class="hamburger-btn" @click="toggleMobileMenu" :aria-expanded="mobileMenuOpen">
        <span></span>
        <span></span>
        <span></span>
      </button>

      <nav class="nav-links" :class="{ 'nav-links-open': mobileMenuOpen }">
      
        <template v-if="isAdmin">
          <Link href="/rezervacija">Rezervacije</Link>
          <Link href="/firme">Firme</Link>
          <Link href="/jelo">Jela</Link>
          <Link href="/dnevna-ponuda">Dnevne ponude</Link>
        </template>
        <Link v-if="isFirmaAdmin" href="/porudzbine-firme">Porudžbine firme</Link>
        <Link v-if="isFirmaAdmin" href="/zaposleni">Zaposleni</Link>
        <Link href="/">Meni</Link>
        <!--<Link href="/korpa">Korpa</Link>--> <!--POSTAVLJENO SADA KAO MODAL, ne koristiti ovo vise-->
        <template v-if="isLoggedIn">
          <Link href="/moje-porudzbine">Moje porudžbine</Link>
          <a href="#" @click.prevent="logout">Odjava</a>
        </template>
        <template v-else>
          <Link href="/login">Prijava</Link>
          <Link href="/register">Registracija</Link>
        </template>
      </nav>
    </header>

    <div class="hero">
      <h1>{{ title }}</h1>
    </div>

    <main class="page-content">
          <Toaster position="bottom-right" rich-colors />
      <p v-if="firma?.status === 'na_cekanju'" class="obavestenje">
        Firma {{ firma.naziv }} čeka odobrenje. Možete da pogledate meni, a poručivanje će biti moguće kad je odobrimo.
      </p>
      <p v-else-if="firma?.status === 'blokirana'" class="obavestenje">
        Firma {{ firma.naziv }} je blokirana i poručivanje nije moguće. Kontaktirajte restoran.
      </p>
      <slot />
    </main>

    <footer class="site-footer">
      <div class="footer-main">
        <div class="foot-col">
          <nav class="nav-links">
            <Link href="#" @click="redirectPavle">Glavni sajt</Link> <!--srediti-->
            <template v-if="isAdmin">
              <Link href="/rezervacija">Rezervacije</Link>
              <Link href="/firme">Firme</Link>
              <Link href="/jelo">Jela</Link>
              <Link href="/dnevna-ponuda">Dnevne ponude</Link>
            </template>
            <Link v-if="isFirmaAdmin" href="/porudzbine-firme">Porudžbine firme</Link>
            <Link v-if="isFirmaAdmin" href="/zaposleni">Zaposleni</Link>
            <Link href="/">Meni</Link>
            <!--<Link href="/korpa">Korpa</Link>--> <!--POSTAVLJENO SADA KAO MODAL, ne koristiti ovo vise-->

            <Link href="/moje-porudzbine">Moje porudžbine</Link>
            <Link href="#"  @click="logout()">Odjava</Link>
          </nav>
        </div>
        <div class="foot-col">

        </div>
      </div>

      © {{ new Date().getFullYear() }} Restoran Pavle
    </footer>
  </div>
</template>
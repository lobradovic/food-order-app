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

// Redosled prati dan u restoranu: porudžbine, šta se nudi, pa ono što se ređe menja.
const ADMIN_LINKOVI = [
  ['/admin', 'Danas'],
  ['/rezervacija', 'Porudžbine'],
  ['/dnevna-ponuda', 'Dnevna ponuda'],
  ['/combo-obroci', 'Combo obroci'],
  ['/jelo', 'Jela'],
  ['/firme', 'Firme'],
]

const putanja = computed(() => page.url.split('?')[0])
const uAdminDelu = computed(() => isAdmin.value && ADMIN_LINKOVI.some(([href]) => href === putanja.value))

const linkovi = computed(() => {
  if (uAdminDelu.value) return ADMIN_LINKOVI

  return [
    ['/', 'Meni'],
    ...(isLoggedIn.value ? [['/moje-porudzbine', 'Moje porudžbine']] : []),
    ...(isFirmaAdmin.value
      ? [
          ['/porudzbine-firme', 'Porudžbine firme'],
          ['/zaposleni', 'Zaposleni'],
        ]
      : []),
    ...(isAdmin.value ? [['/admin', 'Administracija']] : []),
  ]
})

const naPocetnoj = computed(() => page.component === 'Meni/Index')
const danasnjiDatum = new Date().toLocaleDateString('sr-Latn-RS', { weekday: 'long', day: 'numeric', month: 'long' })

const mobileMenuOpen = ref(false)

const nalog = ref(null)
const nalogOtvoren = ref(false)

function zatvoriNalog(event) {
  if (event.type === 'keydown' ? event.key === 'Escape' : !nalog.value?.contains(event.target)) {
    nalogOtvoren.value = false
  }
}

function toggleMobileMenu() {
  mobileMenuOpen.value = !mobileMenuOpen.value
}


let removeNavigateListener
onMounted(() => {
  removeNavigateListener = router.on('navigate', () => {
    mobileMenuOpen.value = false
    nalogOtvoren.value = false
  })
  document.addEventListener('click', zatvoriNalog)
  document.addEventListener('keydown', zatvoriNalog)
})
onUnmounted(() => {
  removeNavigateListener?.()
  document.removeEventListener('click', zatvoriNalog)
  document.removeEventListener('keydown', zatvoriNalog)
})

watch(userId, (id) => cart.ucitajZaKorisnika(id), { immediate: true })
</script>

<template>
  <div class="page-flex">
    <div v-if="!uAdminDelu" class="topbar">
      <span class="topbar-adresa">Mike Petrovića Alasa 12-14, Beograd</span>
      <a href="tel:+38169620007">+381 69 620 007</a>
      <span>Radno vreme: pon–pet 08–15</span>
    </div>

    <header class="navbar">
      <Link href="/" class="logo-main"><img src="/images/logo-black.png" alt="Restoran Pavle" width="1024" height="148"></Link>

      <button type="button" class="hamburger-btn" aria-label="Meni sajta" @click="toggleMobileMenu" :aria-expanded="mobileMenuOpen">
        <span></span>
        <span></span>
        <span></span>
      </button>

      <nav class="nav-links" :class="{ 'nav-links-open': mobileMenuOpen }" @click="mobileMenuOpen = false">
        <Link v-for="[href, naziv] in linkovi" :key="href" :href="href" :aria-current="putanja === href ? 'page' : undefined">{{ naziv }}</Link>

        <div v-if="isLoggedIn" ref="nalog" class="nalog">
          <button type="button" class="nalog-dugme" aria-controls="nalog-meni" :aria-expanded="nalogOtvoren" @click="nalogOtvoren = !nalogOtvoren">
            <span class="nalog-ime">{{ page.props.auth.user.name }}</span>
          </button>
          <div id="nalog-meni" class="nalog-meni" :class="{ 'nalog-meni-otvoren': nalogOtvoren }">
            <p>
              <strong>{{ page.props.auth.user.name }}</strong>
              {{ firma?.naziv ?? page.props.auth.user.email }}
            </p>
            <Link v-if="uAdminDelu" href="/">Meni za kupce</Link>
            <button type="button" @click="logout">Odjavi se</button>
          </div>
        </div>
        <div v-else class="nalog">
          <Link href="/login">Prijava</Link>
          <Link href="/register">Registracija</Link>
        </div>
      </nav>
    </header>

    <div class="hero" :class="{ 'hero-pocetna': naPocetnoj, 'hero-admin': uAdminDelu }">
      <div class="hero-sadrzaj">
        <p v-if="naPocetnoj" class="hero-pozdrav">Dobrodošli!</p>
        <p v-if="uAdminDelu" class="hero-oznaka">Administracija</p>
        <h1>{{ title }}</h1>
        <p v-if="naPocetnoj" class="hero-datum">Danas je {{ danasnjiDatum }}</p>
      </div>
    </div>

    <main class="page-content">
      <Toaster position="top-center" rich-colors />
      <p v-if="firma?.status === 'na_cekanju'" class="obavestenje">
        Firma {{ firma.naziv }} čeka odobrenje. Možete da pogledate meni, a poručivanje će biti moguće kad je odobrimo.
      </p>
      <p v-else-if="firma?.status === 'blokirana'" class="obavestenje">
        Firma {{ firma.naziv }} je blokirana i poručivanje nije moguće. Kontaktirajte restoran.
      </p>
      <slot />
    </main>

    <footer v-if="!uAdminDelu" class="site-footer">
      <div class="footer-main">
        <div>
          <img src="/images/logo-white.png" alt="Restoran Pavle" width="1024" height="148">
          <p>Ketering za firme, proslave i svakodnevnu ishranu zaposlenih.</p>
        </div>
        <div>
          <h2>Linkovi</h2>
          <ul>
            <li><Link href="/">Meni</Link></li>
            <li v-if="isLoggedIn"><Link href="/moje-porudzbine">Moje porudžbine</Link></li>
            <li><a href="https://restoranpavle.com" target="_blank" rel="noopener">Glavni sajt</a></li>
          </ul>
        </div>
        <div>
          <h2>Kontakt</h2>
          <p>Mike Petrovića Alasa 12-14, Beograd</p>
          <a href="tel:+38169620007">+381 69 620 007</a>
        </div>
        <div>
          <h2>Radno vreme</h2>
          <p>Ponedeljak–petak<br>08:00–15:00</p>
        </div>
      </div>

      <div class="footer-dno">© {{ new Date().getFullYear() }} Restoran Pavle</div>
    </footer>
  </div>
</template>

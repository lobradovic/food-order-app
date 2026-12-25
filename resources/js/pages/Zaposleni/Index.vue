<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '@/components/Modal.vue'
import StatusOznaka from '@/components/StatusOznaka.vue'
import {
  aktiviraj,
  deaktiviraj,
  novaLozinka,
  pregledCsv,
  store,
  uvezi,
} from '@/actions/App/Http/Controllers/ZaposleniController'

const props = defineProps({ zaposleni: Array, title: String })

const pretraga = ref('')
const prikazani = computed(() => {
  const upit = pretraga.value.trim().toLowerCase()
  if (!upit) return props.zaposleni
  return props.zaposleni.filter((z) => `${z.name} ${z.email}`.toLowerCase().includes(upit))
})

const showForma = ref(false)
const showUvoz = ref(false)
const form = ref({ ime: '', prezime: '', email: '' })
const fajl = ref(null)
const pregled = ref([])
const noviNalozi = ref([])
const errors = ref({})
const processing = ref(false)

const ispravni = computed(() => pregled.value.filter((r) => !r.greska))

function posalji(action, data = {}, onSuccess = () => {}) {
  processing.value = true
  errors.value = {}

  router.visit(action.url, {
    method: action.method,
    data,
    preserveScroll: true,
    preserveState: true,
    onSuccess,
    onError: (e) => {
      errors.value = e
    },
    onFlash: (flash) => {
      if (flash.noviNalozi) noviNalozi.value = flash.noviNalozi
      if (flash.pregledUvoza) pregled.value = flash.pregledUvoza
    },
    onFinish: () => {
      processing.value = false
    },
  })
}

function otvoriFormu() {
  form.value = { ime: '', prezime: '', email: '' }
  errors.value = {}
  showForma.value = true
}

function otvoriUvoz() {
  fajl.value = null
  pregled.value = []
  errors.value = {}
  showUvoz.value = true
}

function sacuvaj() {
  posalji(store(), form.value, () => {
    showForma.value = false
  })
}

function ucitajCsv() {
  posalji(pregledCsv(), { fajl: fajl.value })
}

function potvrdiUvoz() {
  const redovi = ispravni.value.map(({ ime, prezime, email }) => ({ ime, prezime, email }))
  posalji(uvezi(), { redovi }, () => {
    showUvoz.value = false
  })
}

function resetujLozinku(z) {
  if (confirm(`Napraviti novu privremenu šifru za "${z.name}"? Stara više neće važiti.`)) {
    posalji(novaLozinka(z.id))
  }
}

function deaktivirajNalog(z) {
  if (confirm(`Deaktivirati nalog "${z.name}"? Porudžbine ostaju sačuvane.`)) {
    posalji(deaktiviraj(z.id))
  }
}

function zatvoriSifre() {
  if (confirm('Šifre se posle zatvaranja više ne mogu videti. Da li ste ih sačuvali?')) {
    noviNalozi.value = []
  }
}

function csvPolje(vrednost) {
  // Apostrof sprečava Excel da ime koje počinje sa = + - @ izvrši kao formulu.
  const bezbedno = /^[=+\-@\t\r]/.test(vrednost) ? `'${vrednost}` : vrednost
  return `"${bezbedno.replaceAll('"', '""')}"`
}

function preuzmi(naziv, redovi) {
  const sadrzaj = '\uFEFF' + redovi.map((r) => r.map(csvPolje).join(';')).join('\r\n')
  const url = URL.createObjectURL(new Blob([sadrzaj], { type: 'text/csv;charset=utf-8' }))
  const link = document.createElement('a')
  link.href = url
  link.download = naziv
  link.click()
  URL.revokeObjectURL(url)
}

function preuzmiSifre() {
  preuzmi('pristupni-podaci.csv', [
    ['Ime i prezime', 'Email', 'Privremena šifra'],
    ...noviNalozi.value.map((n) => [n.name, n.email, n.lozinka]),
  ])
}

function preuzmiSablon() {
  preuzmi('zaposleni-sablon.csv', [['Ime', 'Prezime', 'Email']])
}
</script>

<template>
  <div class="alatke razdvoj">
    <div class="akcije">
      <button type="button" class="dugme dugme-glavno" @click="otvoriFormu">Novi zaposleni</button>
      <button type="button" class="dugme" @click="otvoriUvoz">Uvezi iz CSV-a</button>
    </div>
    <div v-if="zaposleni.length" class="polje">
      <input v-model="pretraga" type="search" placeholder="Ime ili email" aria-label="Pretraga zaposlenih" />
    </div>
  </div>

  <p v-if="!zaposleni.length" class="prazno">Još uvek nema zaposlenih. Dodajte ih pojedinačno ili uvezite iz CSV fajla.</p>
  <p v-else-if="!prikazani.length" class="prazno">Nema zaposlenih koji odgovaraju pretrazi.</p>
  <table v-else class="table">
    <thead>
      <tr>
        <th>Ime i prezime</th>
        <th>Email</th>
        <th>Status</th>
        <th><span class="sr-only">Opcije</span></th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="z in prikazani" :key="z.id">
        <td class="table-naslov">{{ z.name }}</td>
        <td class="table-ceo-red">{{ z.email }}</td>
        <td><StatusOznaka :naziv="!z.aktivan ? 'Deaktiviran' : z.ceka_prvu_prijavu ? 'Privremena šifra' : 'Aktivan'" /></td>
        <td class="akcije-celija">
          <div class="akcije">
            <template v-if="z.aktivan">
              <button type="button" class="dugme" :disabled="processing" @click="resetujLozinku(z)">Nova šifra</button>
              <button type="button" class="dugme dugme-opasno" :disabled="processing" @click="deaktivirajNalog(z)">Deaktiviraj</button>
            </template>
            <button v-else type="button" class="dugme" :disabled="processing" @click="posalji(aktiviraj(z.id))">Aktiviraj</button>
          </div>
        </td>
      </tr>
    </tbody>
  </table>

  <Modal :show="showForma" @close="showForma = false">
    <h2 class="section-heading">Novi zaposleni</h2>
    <form @submit.prevent="sacuvaj">
      <div v-for="[polje, naziv, tip] in [['ime', 'Ime', 'text'], ['prezime', 'Prezime', 'text'], ['email', 'Email', 'email']]" :key="polje" class="polje">
        <label :for="`zaposleni-${polje}`">{{ naziv }}</label>
        <input :id="`zaposleni-${polje}`" v-model="form[polje]" :type="tip" required />
        <div v-if="errors[polje]" class="greska">{{ errors[polje] }}</div>
      </div>
      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno" :disabled="processing">Napravi nalog</button>
        <button type="button" class="dugme" @click="showForma = false">Otkaži</button>
      </div>
    </form>
  </Modal>

  <Modal :show="showUvoz" @close="showUvoz = false">
    <h2 class="section-heading">Uvoz zaposlenih</h2>

    <form v-if="!pregled.length" @submit.prevent="ucitajCsv">
      <p class="razdvoj">Fajl treba da ima kolone Ime, Prezime i Email.</p>
      <div class="razdvoj">
        <input type="file" accept=".csv,.txt" required aria-label="CSV fajl" @change="fajl = $event.target.files[0]" />
        <div v-if="errors.fajl" class="greska">{{ errors.fajl }}</div>
      </div>
      <div class="akcije">
        <button type="submit" class="dugme dugme-glavno" :disabled="processing || !fajl">Pregledaj</button>
        <button type="button" class="dugme" @click="preuzmiSablon">Preuzmi šablon</button>
      </div>
    </form>

    <template v-else>
      <p class="razdvoj">
        Ispravnih redova: <strong>{{ ispravni.length }}</strong>, sa greškom: <strong>{{ pregled.length - ispravni.length }}</strong>.
        Redovi sa greškom se preskaču.
      </p>
      <div class="lista-skrol razdvoj">
        <table class="table">
          <thead>
            <tr><th>Red</th><th>Ime i prezime</th><th>Email</th><th>Provera</th></tr>
          </thead>
          <tbody>
            <tr v-for="r in pregled" :key="r.red">
              <td data-oznaka="Red">{{ r.red }}</td>
              <td>{{ r.ime }} {{ r.prezime }}</td>
              <td>{{ r.email }}</td>
              <td :class="{ greska: r.greska }">{{ r.greska ?? 'U redu' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="Object.keys(errors).length" class="greska razdvoj">Uvoz nije uspeo. Učitajte fajl ponovo.</p>
      <div class="akcije">
        <button type="button" class="dugme dugme-glavno" :disabled="processing || !ispravni.length" @click="potvrdiUvoz">Napravi naloge ({{ ispravni.length }})</button>
        <button type="button" class="dugme" @click="otvoriUvoz">Drugi fajl</button>
      </div>
    </template>
  </Modal>

  <Modal :show="noviNalozi.length > 0" @close="zatvoriSifre">
    <h2 class="section-heading">Privremene šifre</h2>
    <p class="razdvoj">
      Sačuvajte šifre sada, jer se kasnije ne mogu ponovo videti. Zaposleni pri prvoj prijavi bira svoju lozinku.
    </p>
    <div class="lista-skrol razdvoj">
      <table class="table">
        <thead>
          <tr><th>Ime i prezime</th><th>Email</th><th>Šifra</th></tr>
        </thead>
        <tbody>
          <tr v-for="n in noviNalozi" :key="n.email">
            <td>{{ n.name }}</td>
            <td>{{ n.email }}</td>
            <td><code class="sifra">{{ n.lozinka }}</code></td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="akcije">
      <button type="button" class="dugme dugme-glavno" @click="preuzmiSifre">Preuzmi CSV</button>
      <button type="button" class="dugme" @click="zatvoriSifre">Zatvori</button>
    </div>
  </Modal>
</template>

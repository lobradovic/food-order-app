import { defineStore } from 'pinia'

interface CartItem {
  jeloId: number | null
  comboId?: number | null
  // Izabrano jelo za svaki deo combo obroka: id dela -> id jela
  delovi?: Record<number, number>
  sastav?: string | null
  nazivJela: string
  cena: number
  kolicina: number
}

type NovaStavka = Omit<CartItem, 'kolicina'>

export function kljucStavke(stavka: NovaStavka): string {
  return stavka.comboId ? `combo-${stavka.comboId}-${JSON.stringify(stavka.delovi)}` : `jelo-${stavka.jeloId}`
}

function storageKey(userId: number | null): string {
  return userId ? `ketering-korpa-${userId}` : 'ketering-korpa-gost'
}

function loadFromStorage(userId: number | null): CartItem[] {
  try {
    const raw = localStorage.getItem(storageKey(userId))
    return raw ? JSON.parse(raw) : []
  } catch {
    return []
  }
}

export const useCartStore = defineStore('cart', {
  state: () => ({
    items: [] as CartItem[],
    ownerId: undefined as number | null | undefined, // undefined = još nije inicijalizovano
  }),
  getters: {
    brojStavki: (state) => state.items.reduce((sum, i) => sum + i.kolicina, 0),
    ukupnaCena: (state) => state.items.reduce((sum, i) => sum + i.cena * i.kolicina, 0),
    zaSlanje: (state) =>
      state.items.map((i) =>
        i.comboId
          ? { combo_obrok_id: i.comboId, delovi: i.delovi, kolicina: i.kolicina }
          : { jelo_id: i.jeloId, kolicina: i.kolicina },
      ),
  },
  actions: {
    ucitajZaKorisnika(userId: number | null) {
      if (this.ownerId === userId) return // već učitano za ovog korisnika, ne diraj ništa
      this.ownerId = userId
      this.items = loadFromStorage(userId)
    },
    dodaj(stavka: NovaStavka) {
      const postojeca = this.items.find((i) => kljucStavke(i) === kljucStavke(stavka))
      if (postojeca) {
        postojeca.kolicina++
      } else {
        this.items.push({ ...stavka, kolicina: 1 })
      }
      this.persist()
    },
    ukloni(stavka: NovaStavka) {
      this.items = this.items.filter((i) => kljucStavke(i) !== kljucStavke(stavka))
      this.persist()
    },
    setKolicina(stavka: NovaStavka, kolicina: number) {
      const item = this.items.find((i) => kljucStavke(i) === kljucStavke(stavka))
      if (item) {
        item.kolicina = Math.max(1, kolicina)
        this.persist()
      }
    },
    isprazni() {
      this.items = []
      this.persist()
    },
    persist() {
      if (this.ownerId === undefined) return // sigurnosna provera, ne piši pre inicijalizacije
      localStorage.setItem(storageKey(this.ownerId), JSON.stringify(this.items))
    },
  },
})
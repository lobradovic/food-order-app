import { defineStore } from 'pinia'

interface CartItem {
  jeloId: number
  nazivJela: string
  cena: number
  kolicina: number
  tipObroka: 'mini' | 'maxi' | null
  salata: { id: number; naziv_jela: string } | null
  pecivo: { id: number; naziv_jela: string } | null
  corba: { id: number; naziv_jela: string } | null
  kolac: { id: number; naziv_jela: string } | null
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

function isti(a: CartItem, b: Omit<CartItem, 'kolicina'>): boolean {
  return a.jeloId === b.jeloId
    && a.tipObroka === b.tipObroka
    && (a.salata?.id ?? null) === (b.salata?.id ?? null)
    && (a.pecivo?.id ?? null) === (b.pecivo?.id ?? null)
    && (a.corba?.id ?? null) === (b.corba?.id ?? null)
    && (a.kolac?.id ?? null) === (b.kolac?.id ?? null)
}

export const useCartStore = defineStore('cart', {
  state: () => ({
    items: [] as CartItem[],
    ownerId: undefined as number | null | undefined, // undefined = još nije inicijalizovano
  }),
  getters: {
    brojStavki: (state) => state.items.reduce((sum, i) => sum + i.kolicina, 0),
    ukupnaCena: (state) => state.items.reduce((sum, i) => sum + i.cena * i.kolicina, 0),
  },
  actions: {
    ucitajZaKorisnika(userId: number | null) {
      if (this.ownerId === userId) return // već učitano za ovog korisnika, ne diraj ništa
      this.ownerId = userId
      this.items = loadFromStorage(userId)
    },
    dodaj(stavka: Omit<CartItem, 'kolicina'>) {
      const postojeca = this.items.find((i) => isti(i, stavka))
      if (postojeca) {
        postojeca.kolicina++
      } else {
        this.items.push({ ...stavka, kolicina: 1 })
      }
      this.persist()
    },
    ukloni(jeloId: number) {
      this.items = this.items.filter((i) => i.jeloId !== jeloId)
      this.persist()
    },
    setKolicina(jeloId: number, kolicina: number) {
      const item = this.items.find((i) => i.jeloId === jeloId)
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
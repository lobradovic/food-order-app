<script setup>
import { computed } from 'vue'

const props = defineProps({ naziv: String })

// U bazi su nazivi bez kvačica, pa ih ovde samo lepše ispisujemo.
const STATUSI = {
  Prihvacena: ['Prihvaćena', 'status-uspeh'],
  Zavrsena: ['Završena', 'status-tiho'],
  Otkazana: ['Otkazana', 'status-greska'],
  Odobrena: ['Odobrena', 'status-uspeh'],
  Blokirana: ['Blokirana', 'status-greska'],
  Aktivan: ['Aktivan', 'status-uspeh'],
  Aktivna: ['Aktivna', 'status-uspeh'],
  Deaktiviran: ['Deaktiviran', 'status-tiho'],
  Neaktivna: ['Neaktivna', 'status-tiho'],
  Neaktivan: ['Neaktivan', 'status-tiho'],
}

const prikaz = computed(() => STATUSI[props.naziv] ?? [props.naziv, ''])
</script>

<template>
  <span class="status" :class="prikaz[1]">{{ prikaz[0] }}</span>
</template>

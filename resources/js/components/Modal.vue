<script setup>
import { nextTick, onUnmounted, ref, watch } from 'vue'

const props = defineProps({ show: Boolean })
const emit = defineEmits(['close'])

const prozor = ref(null)
let prethodniFokus = null

function naTaster(event) {
  if (event.key === 'Escape') emit('close')
}

function oslobodi() {
  document.removeEventListener('keydown', naTaster)
  document.body.classList.remove('modal-otvoren')
}

watch(
  () => props.show,
  async (otvoren) => {
    if (!otvoren) {
      oslobodi()
      prethodniFokus?.focus()
      return
    }

    prethodniFokus = document.activeElement
    document.addEventListener('keydown', naTaster)
    document.body.classList.add('modal-otvoren')
    await nextTick()
    prozor.value?.focus()
  },
)

onUnmounted(() => {
  if (props.show) oslobodi()
})
</script>

<template>
  <div v-if="show" class="modal-overlay" @click.self="emit('close')">
    <div ref="prozor" class="modal-box" role="dialog" aria-modal="true" tabindex="-1">
      <button type="button" class="modal-close" aria-label="Zatvori" @click="emit('close')">&times;</button>
      <slot />
    </div>
  </div>
</template>

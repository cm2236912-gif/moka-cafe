<template>
  <div class="card-moka p-3 h-100 d-flex flex-column justify-content-between">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <div class="text-muted small fw-medium">{{ titulo }}</div>
        <div class="h4 fw-bold text-moka-brown mt-1 mb-1">{{ valor }}</div>
      </div>
      <div
        class="rounded-3 d-flex align-items-center justify-content-center"
        :class="iconoBgClass"
        style="width: 44px; height: 44px;"
      >
        <i :class="['bi', icono, 'fs-5']"></i>
      </div>
    </div>
    <div class="mt-2" v-if="subtitulo">
      <span class="badge" :class="badgeClass">{{ subtitulo }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  titulo: { type: String, required: true },
  valor: { type: [String, Number], required: true },
  subtitulo: { type: String, default: '' },
  icono: { type: String, default: 'bi-cup-hot-fill' },
  variante: { type: String, default: 'moka' } // moka | success | warning | danger | primary
})

const iconoBgClass = computed(() => {
  const mapa = {
    moka: 'bg-moka-beige text-moka-brown',
    success: 'bg-success-subtle text-success',
    warning: 'bg-warning-subtle text-warning-emphasis',
    danger: 'bg-danger-subtle text-danger',
    primary: 'bg-primary-subtle text-primary'
  }
  return mapa[props.variante] || mapa.moka
})

const badgeClass = computed(() => {
  const mapa = {
    moka: 'badge-moka',
    success: 'bg-success-subtle text-success',
    warning: 'bg-warning-subtle text-dark',
    danger: 'bg-danger-subtle text-danger',
    primary: 'bg-primary-subtle text-primary'
  }
  return mapa[props.variante] || mapa.moka
})
</script>

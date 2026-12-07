<template>
  <div
    class="card-moka p-3 h-100 position-relative"
    :class="bordeEstadoClass"
  >
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="d-flex align-items-center gap-2">
        <span class="fs-4">🪑</span>
        <div>
          <h6 class="fw-bold mb-0">Mesa #{{ mesa.numero_mesa }}</h6>
          <small class="text-muted">
            <i class="bi bi-people-fill me-1"></i>Capacidad: {{ mesa.capacidad }} personas
          </small>
        </div>
      </div>
      <span class="badge text-uppercase px-2 py-1" :class="badgeEstadoClass">
        {{ mesa.estado }}
      </span>
    </div>

    <div class="d-flex flex-wrap gap-1 mt-3" v-if="permitirCambio">
      <button
        v-for="est in estadosDisponibles"
        :key="est.valor"
        type="button"
        class="btn btn-sm flex-grow-1"
        :class="mesa.estado === est.valor ? est.btnActivo : 'btn-outline-secondary'"
        :disabled="mesa.estado === est.valor"
        @click="$emit('cambiar-estado', { id_mesa: mesa.id_mesa, estado: est.valor })"
      >
        {{ est.etiqueta }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  mesa: {
    type: Object,
    required: true
  },
  permitirCambio: {
    type: Boolean,
    default: true
  }
})

defineEmits(['cambiar-estado'])

const estadosDisponibles = [
  { valor: 'disponible', etiqueta: 'Disponible', btnActivo: 'btn-success' },
  { valor: 'ocupada', etiqueta: 'Ocupada', btnActivo: 'btn-danger' },
  { valor: 'reservada', etiqueta: 'Reservada', btnActivo: 'btn-warning text-dark' }
]

const badgeEstadoClass = computed(() => {
  if (props.mesa.estado === 'disponible') return 'bg-success text-white'
  if (props.mesa.estado === 'ocupada') return 'bg-danger text-white'
  return 'bg-warning text-dark'
})

const bordeEstadoClass = computed(() => {
  if (props.mesa.estado === 'disponible') return 'border-success border-2'
  if (props.mesa.estado === 'ocupada') return 'border-danger border-2'
  return 'border-warning border-2'
})
</script>

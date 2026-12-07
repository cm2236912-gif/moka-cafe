<template>
  <header class="bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center shadow-sm">
    <div>
      <h2 class="h5 fw-bold text-moka-brown mb-0">{{ tituloActual }}</h2>
      <small class="text-muted">Moka Café — Plataforma de Gestión de Cafetería</small>
    </div>

    <div class="d-flex align-items-center gap-3 mt-2 mt-md-0" v-if="authStore.usuario">
      <div class="text-end d-none d-sm-block">
        <div class="fw-semibold small">{{ authStore.usuario.nombre }}</div>
        <div class="text-muted" style="font-size: 0.75rem;">
          {{ authStore.usuario.correo }} · <strong class="text-moka-brown">{{ authStore.usuario.rol }}</strong>
        </div>
      </div>

      <button
        type="button"
        class="btn btn-sm btn-moka-outline d-flex align-items-center gap-1"
        @click="$emit('logout')"
      >
        <i class="bi bi-power"></i>
        <span>Salir</span>
      </button>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { authStore } from '../../stores/auth'

defineEmits(['logout'])

const route = useRoute()

const tituloActual = computed(() => {
  return route.meta?.titulo || 'Panel Principal Moka Café'
})
</script>

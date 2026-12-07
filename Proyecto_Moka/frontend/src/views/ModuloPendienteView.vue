<template>
  <div class="card-moka p-4">
    <span class="badge badge-moka mb-2">{{ route.meta?.titulo }}</span>
    <h3 class="h4 fw-bold text-moka-brown mb-2">{{ route.meta?.titulo }}</h3>
    <p class="text-muted mb-3">
      Has ingresado con el rol <strong>{{ authStore.usuario?.rol }}</strong>, el cual tiene acceso autorizado a este módulo según la regla de negocio <strong>RN-04</strong>.
    </p>
    <div class="alert alert-info mb-0 small">
      <i class="bi bi-info-circle-fill me-2"></i>
      Este módulo se completará con todas sus operaciones CRUD asíncronas en la <strong>Etapa 5</strong>.
    </div>
  </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { authStore } from '../stores/auth'

const route = useRoute()
</script>

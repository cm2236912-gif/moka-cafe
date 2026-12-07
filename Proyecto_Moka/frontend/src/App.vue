<template>
  <div v-if="!authStore.autenticado || $route.meta?.publica">
    <router-view />
  </div>

  <div v-else class="d-flex min-vh-100">
    <SidebarNav @logout="confirmarLogout" />

    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
      <TopHeader @logout="confirmarLogout" />

      <main class="p-4 flex-grow-1">
        <router-view />
      </main>

      <footer class="text-center py-2 text-muted small border-top bg-white">
        Moka Café © 2026 — Plataforma de Gestión de Cafetería
      </footer>
    </div>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import { authStore } from './stores/auth'
import { authService } from './services/api'
import SidebarNav from './components/layout/SidebarNav.vue'
import TopHeader from './components/layout/TopHeader.vue'

const router = useRouter()

async function confirmarLogout() {
  const confirmacion = await Swal.fire({
    icon: 'question',
    title: '¿Cerrar sesión?',
    text: 'Se cerrará tu sesión actual en Moka Café.',
    showCancelButton: true,
    confirmButtonText: 'Sí, cerrar sesión',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#6f4e37'
  })

  if (!confirmacion.isConfirmed) return

  await authService.logout()
  authStore.limpiarSesion()
  router.push('/login')
}
</script>

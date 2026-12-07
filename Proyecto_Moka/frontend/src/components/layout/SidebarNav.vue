<template>
  <aside class="bg-moka-dark text-white d-flex flex-column justify-content-between p-3" style="width: 265px; min-height: 100vh; flex-shrink: 0;">
    <div>
      <!-- Logo Moka Café -->
      <div class="d-flex align-items-center gap-2 px-2 py-2 mb-3 border-bottom border-secondary">
        <span class="fs-2">☕</span>
        <div>
          <div class="fw-bold fs-5 lh-1 text-white font-serif-moka">MOKA CAFÉ</div>
          <small class="text-moka-caramel" style="font-size: 0.75rem;">Panel de Gestión Web</small>
        </div>
      </div>

      <!-- Tarjeta del Usuario Autenticado y su Rol -->
      <div class="p-2 px-3 mb-3 rounded-3" style="background: rgba(255,255,255,0.08);" v-if="authStore.usuario">
        <div class="small text-white-50">Sesión activa como:</div>
        <div class="fw-bold text-white text-truncate">{{ authStore.usuario.nombre }}</div>
        <span class="badge bg-warning text-dark mt-1">
          <i class="bi bi-person-vcard-fill me-1"></i>{{ authStore.usuario.rol }}
        </span>
      </div>

      <!-- Menú de navegación filtrado dinámicamente según el rol -->
      <div class="small text-uppercase text-white-50 px-2 mb-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
        Menú Principal
      </div>

      <ul class="nav nav-pills flex-column gap-1">
        <li class="nav-item" v-for="item in menuAutorizado" :key="item.ruta">
          <router-link
            :to="item.ruta"
            class="nav-link d-flex align-items-center gap-2 py-2 px-3 rounded-3"
            :class="$route.path === item.ruta ? 'bg-warning text-dark fw-bold shadow-sm' : 'text-white-50 hover-moka-nav'"
          >
            <i :class="['bi', item.icono, 'fs-6']"></i>
            <span>{{ item.titulo }}</span>
          </router-link>
        </li>
      </ul>
    </div>

    <!-- Pie de barra lateral con botón de cierre de sesión -->
    <div class="pt-3 border-top border-secondary">
      <button
        type="button"
        class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2"
        @click="$emit('logout')"
      >
        <i class="bi bi-box-arrow-left"></i>
        <span>Cerrar Sesión</span>
      </button>
    </div>
  </aside>
</template>

<script setup>
import { computed } from 'vue'
import { authStore } from '../../stores/auth'

defineEmits(['logout'])

const itemsMenu = [
  {
    titulo: 'Dashboard General',
    ruta: '/dashboard',
    icono: 'bi-speedometer2',
    roles: ['Administrador', 'Mesero', 'Cocina', 'Encargado de inventario']
  },
  {
    titulo: 'Menú y Reseñas',
    ruta: '/menu',
    icono: 'bi-cup-hot-fill',
    roles: ['Administrador', 'Mesero', 'Cocina', 'Encargado de inventario', 'Cliente']
  },
  {
    titulo: 'Pedidos y Cocina',
    ruta: '/pedidos',
    icono: 'bi-receipt-cutoff',
    roles: ['Administrador', 'Mesero', 'Cocina']
  },
  {
    titulo: 'Control de Mesas',
    ruta: '/mesas',
    icono: 'bi-grid-3x3-gap-fill',
    roles: ['Administrador', 'Mesero']
  },
  {
    titulo: 'Reservaciones',
    ruta: '/reservaciones',
    icono: 'bi-calendar2-check-fill',
    roles: ['Administrador', 'Mesero', 'Cliente']
  },
  {
    titulo: 'Pagos y Caja',
    ruta: '/pagos',
    icono: 'bi-cash-coin',
    roles: ['Administrador', 'Mesero']
  },
  {
    titulo: 'Clientes e Historial',
    ruta: '/clientes',
    icono: 'bi-people-fill',
    roles: ['Administrador', 'Mesero']
  },
  {
    titulo: 'Productos y Recetas',
    ruta: '/productos',
    icono: 'bi-cup-straw',
    roles: ['Administrador']
  },
  {
    titulo: 'Categorías',
    ruta: '/categorias',
    icono: 'bi-tags-fill',
    roles: ['Administrador']
  },
  {
    titulo: 'Inventario e Insumos',
    ruta: '/inventario',
    icono: 'bi-box-seam-fill',
    roles: ['Administrador', 'Encargado de inventario']
  },
  {
    titulo: 'Promociones',
    ruta: '/promociones',
    icono: 'bi-percent',
    roles: ['Administrador']
  },
  {
    titulo: 'Usuarios y Roles',
    ruta: '/usuarios',
    icono: 'bi-person-gear',
    roles: ['Administrador']
  },
  {
    titulo: 'Reportes y Gráficas',
    ruta: '/reportes',
    icono: 'bi-bar-chart-line-fill',
    roles: ['Administrador']
  }
]

const menuAutorizado = computed(() => {
  const rolActual = authStore.usuario?.rol || ''
  return itemsMenu.filter((item) => item.roles.includes(rolActual))
})
</script>

<style scoped>
.hover-moka-nav:hover {
  background-color: rgba(255, 255, 255, 0.1);
  color: #fff !important;
}
</style>

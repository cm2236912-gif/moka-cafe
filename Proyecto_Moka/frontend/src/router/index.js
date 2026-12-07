import { createRouter, createWebHashHistory } from 'vue-router'
import Swal from 'sweetalert2'
import { authStore } from '../stores/auth'
import LoginView from '../views/LoginView.vue'
import DashboardView from '../views/DashboardView.vue'
import MvcDiagnosticoView from '../views/MvcDiagnosticoView.vue'
import UsuariosView from '../views/UsuariosView.vue'
import CategoriasView from '../views/CategoriasView.vue'
import ProductosView from '../views/ProductosView.vue'
import ClientesView from '../views/ClientesView.vue'
import MesasView from '../views/MesasView.vue'
import ReservacionesView from '../views/ReservacionesView.vue'
import InventarioView from '../views/InventarioView.vue'
import PromocionesView from '../views/PromocionesView.vue'
import MenuView from '../views/MenuView.vue'
import PedidosView from '../views/PedidosView.vue'
import PagosView from '../views/PagosView.vue'
import ReportesView from '../views/ReportesView.vue'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { publica: true, titulo: 'Iniciar Sesión | Moka Café' }
  },
  {
    path: '/',
    redirect: () => {
      if (!authStore.autenticado) return '/login'
      return authStore.usuario?.rol === 'Cliente' ? '/menu' : '/dashboard'
    }
  },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: DashboardView,
    meta: {
      titulo: 'Dashboard General',
      roles: ['Administrador', 'Mesero', 'Cocina', 'Encargado de inventario']
    }
  },
  {
    path: '/menu',
    name: 'menu',
    component: MenuView,
    meta: {
      titulo: 'Catálogo del Menú y Reseñas',
      roles: ['Administrador', 'Mesero', 'Cocina', 'Encargado de inventario', 'Cliente']
    }
  },
  {
    path: '/pedidos',
    name: 'pedidos',
    component: PedidosView,
    meta: {
      titulo: 'Gestión de Pedidos y Tablero de Cocina',
      roles: ['Administrador', 'Mesero', 'Cocina']
    }
  },
  {
    path: '/mesas',
    name: 'mesas',
    component: MesasView,
    meta: {
      titulo: 'Control Visual de Mesas',
      roles: ['Administrador', 'Mesero']
    }
  },
  {
    path: '/reservaciones',
    name: 'reservaciones',
    component: ReservacionesView,
    meta: {
      titulo: 'Reservaciones de Mesas',
      roles: ['Administrador', 'Mesero', 'Cliente']
    }
  },
  {
    path: '/pagos',
    name: 'pagos',
    component: PagosView,
    meta: {
      titulo: 'Registro de Pagos y Comprobantes',
      roles: ['Administrador', 'Mesero']
    }
  },
  {
    path: '/clientes',
    name: 'clientes',
    component: ClientesView,
    meta: {
      titulo: 'Administración de Clientes e Historial',
      roles: ['Administrador', 'Mesero']
    }
  },
  {
    path: '/productos',
    name: 'productos',
    component: ProductosView,
    meta: {
      titulo: 'Administración de Productos y Recetas',
      roles: ['Administrador']
    }
  },
  {
    path: '/categorias',
    name: 'categorias',
    component: CategoriasView,
    meta: {
      titulo: 'Administración de Categorías',
      roles: ['Administrador']
    }
  },
  {
    path: '/inventario',
    name: 'inventario',
    component: InventarioView,
    meta: {
      titulo: 'Control de Inventario y Alertas de Stock',
      roles: ['Administrador', 'Encargado de inventario']
    }
  },
  {
    path: '/promociones',
    name: 'promociones',
    component: PromocionesView,
    meta: {
      titulo: 'Administración de Promociones',
      roles: ['Administrador']
    }
  },
  {
    path: '/usuarios',
    name: 'usuarios',
    component: UsuariosView,
    meta: {
      titulo: 'Administración de Usuarios y Empleados',
      roles: ['Administrador']
    }
  },
  {
    path: '/reportes',
    name: 'reportes',
    component: ReportesView,
    meta: {
      titulo: 'Reportes de Ventas y Estadísticas',
      roles: ['Administrador']
    }
  },
  {
    path: '/mvc-diagnostico',
    name: 'mvc-diagnostico',
    component: MvcDiagnosticoView,
    meta: {
      titulo: 'Diagnóstico del Sistema',
      roles: ['Administrador']
    }
  }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes
})

let sesionInicialVerificada = false

router.beforeEach(async (to) => {
  if (!sesionInicialVerificada) {
    sesionInicialVerificada = true
    await authStore.verificarSesionServidor()
  }

  if (to.meta?.publica) {
    if (authStore.autenticado) {
      return authStore.usuario?.rol === 'Cliente' ? '/menu' : '/dashboard'
    }
    return true
  }

  if (!authStore.autenticado) {
    return '/login'
  }

  const rolesPermitidos = to.meta?.roles || []
  if (rolesPermitidos.length > 0 && !authStore.tieneRol(rolesPermitidos)) {
    Swal.fire({
      icon: 'warning',
      title: 'Acceso Restringido',
      text: `Tu rol actual (${authStore.usuario?.rol}) no tiene permiso para acceder a "${to.meta?.titulo}".`,
      confirmButtonColor: '#6f4e37'
    })
    return authStore.usuario?.rol === 'Cliente' ? '/menu' : '/dashboard'
  }

  return true
})

export default router

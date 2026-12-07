<template>
  <div>
    <!-- Encabezado y Pestañas de Pedidos -->
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <span class="badge badge-moka mb-1">ÓRDENES Y COMANDAS</span>
        <h3 class="h5 fw-bold mb-1">Gestión de Pedidos y Tablero de Preparación</h3>
        <p class="text-muted small mb-0">
          Registra órdenes por mesa o mostrador y supervisa su avance en barra y cocina en tiempo real.
        </p>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button
          v-if="puedeCrearPedido"
          type="button"
          class="btn btn-sm px-3"
          :class="pestana === 'crear' ? 'btn-moka' : 'btn-moka-outline'"
          @click="pestana = 'crear'"
        >
          <i class="bi bi-cart-plus-fill me-1"></i>Nuevo Pedido
        </button>
        <button
          type="button"
          class="btn btn-sm px-3"
          :class="pestana === 'tablero' ? 'btn-moka' : 'btn-moka-outline'"
          @click="pestana = 'tablero'"
        >
          <i class="bi bi-kanban-fill me-1"></i>Tablero Cocina / Barra
        </button>
        <button
          type="button"
          class="btn btn-sm px-3"
          :class="pestana === 'historial' ? 'btn-moka' : 'btn-moka-outline'"
          @click="pestana = 'historial'"
        >
          <i class="bi bi-list-ul me-1"></i>Todos los Pedidos ({{ pedidos.length }})
        </button>
      </div>
    </div>

    <!-- PESTAÑA 1: CREACIÓN DE PEDIDOS -->
    <div class="row g-4" v-if="pestana === 'crear' && puedeCrearPedido">
      <!-- Catálogo de Productos Activos -->
      <div class="col-lg-7">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              <i class="bi bi-cup-hot-fill me-2 text-moka-brown"></i>1. Selecciona los Productos
            </h4>
            <input
              type="text"
              class="form-control form-control-sm"
              style="width: 220px;"
              placeholder="Buscar producto..."
              v-model="busquedaProd"
            />
          </div>

          <div class="row g-2">
            <div
              class="col-sm-6"
              v-for="p in productosCatalogoFiltrados"
              :key="p.id_producto"
            >
              <div
                class="p-2 px-3 rounded-3 border bg-white d-flex justify-content-between align-items-center h-100"
                style="cursor: pointer;"
                @click="agregarAlCarrito(p)"
              >
                <div class="me-2">
                  <div class="fw-bold small">{{ p.nombre }}</div>
                  <div class="small">
                    <template v-if="p.descuento_unitario > 0">
                      <span class="text-decoration-line-through text-muted me-1">${{ Number(p.precio).toFixed(2) }}</span>
                      <span class="text-success fw-bold">${{ Number(p.precio_promocion).toFixed(2) }}</span>
                    </template>
                    <template v-else>
                      <span class="text-moka-brown fw-bold">${{ Number(p.precio).toFixed(2) }} MXN</span>
                    </template>
                  </div>
                </div>
                <button type="button" class="btn btn-sm btn-moka">
                  <i class="bi bi-plus-lg"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Carrito del Pedido y Resumen de Totales -->
      <div class="col-lg-5">
        <div class="card-moka p-4">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-receipt-cutoff me-2 text-moka-brown"></i>2. Mesa, Cliente y Resumen de la Orden
          </h4>

          <div class="row g-2 mb-3">
            <div class="col-sm-6">
              <label class="form-label small fw-semibold">Mesa Asignada *</label>
              <select
                class="form-select form-select-sm"
                :class="{ 'is-invalid': errorMesa || mesaSeleccionadaOcupada }"
                v-model.number="formPedido.mesa_id"
                @change="validarMesaSeleccionada"
              >
                <option :value="0" disabled>Selecciona una mesa disponible...</option>
                <option
                  v-for="m in mesas"
                  :key="m.id_mesa"
                  :value="Number(m.id_mesa)"
                  :disabled="m.estado === 'ocupada'"
                >
                  Mesa #{{ m.numero_mesa }} — {{ m.estado === 'ocupada' ? 'OCUPADA (No disponible)' : m.estado + ' · Cap. ' + m.capacidad }}
                </option>
              </select>
              <div class="invalid-feedback d-block" v-if="errorMesa">
                {{ errorMesa }}
              </div>
              <div class="invalid-feedback d-block" v-else-if="mesaSeleccionadaOcupada">
                Esta mesa ya está ocupada. Selecciona una mesa disponible.
              </div>
            </div>
            <div class="col-sm-6">
              <label class="form-label small fw-semibold">Cliente</label>
              <select class="form-select form-select-sm" v-model.number="formPedido.cliente_id">
                <option v-for="c in clientes" :key="c.id_cliente" :value="Number(c.id_cliente)">
                  {{ c.nombre }}
                </option>
              </select>
            </div>
          </div>

          <div v-if="carrito.length === 0" class="text-center text-muted py-4 border rounded-3 bg-light mb-3 small">
            Haz clic en los productos de la izquierda para agregarlos a la orden.
          </div>

          <div class="table-responsive mb-3" v-else>
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Producto</th>
                  <th class="text-center">Cant.</th>
                  <th class="text-end">Subtotal</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, idx) in carrito" :key="item.producto_id">
                  <td>
                    <div class="fw-semibold small">{{ item.nombre }}</div>
                    <small class="text-muted">${{ Number(item.precio_unitario).toFixed(2) }} c/u</small>
                  </td>
                  <td class="text-center" style="width: 110px;">
                    <div class="btn-group btn-group-sm">
                      <button type="button" class="btn btn-outline-secondary" @click="cambiarCantidad(idx, -1)">-</button>
                      <span class="btn btn-light disabled fw-bold text-dark">{{ item.cantidad }}</span>
                      <button type="button" class="btn btn-outline-secondary" @click="cambiarCantidad(idx, 1)">+</button>
                    </div>
                  </td>
                  <td class="text-end fw-bold small">
                    ${{ (item.cantidad * item.precio_unitario).toFixed(2) }}
                  </td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm text-danger p-0" @click="carrito.splice(idx, 1)">
                      <i class="bi bi-x-circle-fill"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="p-3 rounded-3 bg-moka-beige mb-3">
            <div class="d-flex justify-content-between small mb-1">
              <span>Subtotal:</span>
              <strong>${{ subtotalCalculado.toFixed(2) }} MXN</strong>
            </div>
            <div class="d-flex justify-content-between small mb-1 text-success">
              <span>Descuento Promociones:</span>
              <strong>-${{ descuentoCalculado.toFixed(2) }} MXN</strong>
            </div>
            <div class="d-flex justify-content-between h5 fw-bold text-moka-brown mb-0 pt-2 border-top">
              <span>Total a Pagar:</span>
              <span>${{ totalCalculado.toFixed(2) }} MXN</span>
            </div>
          </div>

          <button
            type="button"
            class="btn btn-moka w-100 py-2"
            :disabled="guardando || carrito.length === 0 || mesaSeleccionadaOcupada || !formPedido.mesa_id"
            @click="enviarPedido"
          >
            <span v-if="guardando" class="spinner-border spinner-border-sm me-1"></span>
            <i v-else class="bi bi-check2-circle me-1"></i>
            Confirmar y Enviar a Cocina
          </button>
        </div>
      </div>
    </div>

    <!-- PESTAÑA 2: TABLERO DE COCINA / BARRA Y MESEROS -->
    <div v-else-if="pestana === 'tablero'">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div class="small text-muted">
          <i class="bi bi-clock-history me-1"></i>Flujo de preparación:
          <strong>Pendiente → En preparación → Listo → Entregado</strong>
        </div>
        <button class="btn btn-sm btn-moka-outline" @click="cargarPedidos">
          <i class="bi bi-arrow-clockwise me-1"></i>Refrescar Tablero
        </button>
      </div>

      <div class="row g-3">
        <div class="col-lg-4" v-for="col in columnasTablero" :key="col.estado_id">
          <div class="card-moka p-3 h-100">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
              <h4 class="h6 fw-bold mb-0">
                <i :class="['bi me-2', col.icono, col.colorTexto]"></i>{{ col.titulo }}
              </h4>
              <span class="badge" :class="col.badgeClass">
                {{ obtenerPedidosPorEstado(col.estado_id).length }}
              </span>
            </div>

            <div v-if="obtenerPedidosPorEstado(col.estado_id).length === 0" class="text-center text-muted small py-4">
              Sin órdenes en esta etapa.
            </div>

            <div class="d-flex flex-column gap-3" v-else>
              <div
                class="p-3 rounded-3 border bg-white shadow-sm"
                v-for="ped in obtenerPedidosPorEstado(col.estado_id)"
                :key="ped.id_pedido"
              >
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <div>
                    <span class="fw-bold text-moka-brown">Pedido #{{ ped.id_pedido }}</span>
                    <span class="badge badge-moka ms-2">Mesa #{{ ped.numero_mesa }}</span>
                  </div>
                  <small class="text-muted">{{ ped.fecha_pedido.slice(11, 16) }} hrs</small>
                </div>

                <div class="small text-muted mb-2">
                  Cliente: <strong>{{ ped.cliente_nombre }}</strong>
                </div>

                <ul class="list-unstyled small mb-3 p-2 rounded bg-light">
                  <li v-for="det in ped.detalles" :key="det.id_detalle" class="d-flex justify-content-between">
                    <span><strong>{{ det.cantidad }}x</strong> {{ det.producto_nombre }}</span>
                    <span>${{ Number(det.subtotal).toFixed(2) }}</span>
                  </li>
                </ul>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                  <span class="fw-bold text-moka-brown">Total: ${{ Number(ped.total).toFixed(2) }}</span>

                  <div class="d-flex gap-1">
                    <button
                      v-if="Number(ped.estado_id) === 1"
                      class="btn btn-sm btn-warning text-dark fw-semibold"
                      @click="avanzarEstado(ped, 2)"
                    >
                      <i class="bi bi-fire me-1"></i>Preparar
                    </button>
                    <button
                      v-if="Number(ped.estado_id) === 2"
                      class="btn btn-sm btn-info text-dark fw-semibold"
                      @click="avanzarEstado(ped, 3)"
                    >
                      <i class="bi bi-bell-fill me-1"></i>Marcar Listo
                    </button>
                    <button
                      v-if="Number(ped.estado_id) === 3"
                      class="btn btn-sm btn-success fw-semibold"
                      @click="avanzarEstado(ped, 4)"
                    >
                      <i class="bi bi-check2-all me-1"></i>Entregar
                    </button>
                    <button
                      v-if="[1, 2].includes(Number(ped.estado_id)) && !ped.pagado"
                      class="btn btn-sm btn-outline-danger"
                      title="Cancelar pedido"
                      @click="avanzarEstado(ped, 5)"
                    >
                      <i class="bi bi-x-lg"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- PESTAÑA 3: HISTORIAL COMPLETO DE PEDIDOS -->
    <div class="card-moka p-4" v-else>
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          Historial de Pedidos ({{ pedidosFiltrados.length }})
        </h4>
        <div class="input-group input-group-sm" style="max-width: 300px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar folio, cliente, mesa, estado..."
            v-model="busquedaPedidos"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Folio</th>
              <th>Fecha</th>
              <th>Mesa</th>
              <th>Cliente</th>
              <th>Atendió</th>
              <th>Productos</th>
              <th class="text-end">Subtotal</th>
              <th class="text-end">Desc.</th>
              <th class="text-end">Total</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Pago</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="pedidosPaginados.length === 0">
              <td colspan="11" class="text-center text-muted py-4">
                No se encontraron pedidos que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="p in pedidosPaginados" :key="p.id_pedido">
              <td class="fw-bold text-moka-brown">#{{ p.id_pedido }}</td>
              <td class="small">{{ p.fecha_pedido }}</td>
              <td><span class="badge badge-moka">Mesa #{{ p.numero_mesa }}</span></td>
              <td>{{ p.cliente_nombre }}</td>
              <td class="small">{{ p.empleado_nombre }}</td>
              <td class="small">
                <div v-for="d in p.detalles" :key="d.id_detalle">
                  {{ d.cantidad }}x {{ d.producto_nombre }}
                </div>
              </td>
              <td class="text-end">${{ Number(p.subtotal).toFixed(2) }}</td>
              <td class="text-end text-success">-${{ Number(p.descuento).toFixed(2) }}</td>
              <td class="text-end fw-bold text-moka-brown">${{ Number(p.total).toFixed(2) }}</td>
              <td class="text-center">
                <span class="badge" :class="badgeEstadoPedido(p.estado_id)">
                  {{ p.nombre_estado }}
                </span>
              </td>
              <td class="text-center">
                <span v-if="p.pagado" class="badge bg-success-subtle text-success">
                  Pagado ({{ p.metodo_pago }})
                </span>
                <span v-else-if="Number(p.estado_id) === 5" class="badge bg-secondary-subtle text-secondary">
                  Anulado
                </span>
                <span v-else class="badge bg-warning-subtle text-dark">
                  Por cobrar
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="pedidosFiltrados.length"
        v-model:current-page="paginaPedidos"
        v-model:page-size="tamanoPedidos"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import Swal from 'sweetalert2'
import { pedidosService, productosService, mesasService, clientesService } from '../services/api'
import { authStore } from '../stores/auth'
import TablePagination from '../components/common/TablePagination.vue'

const puedeCrearPedido = computed(() => {
  const rol = authStore.usuario?.rol || ''
  return ['Administrador', 'Mesero'].includes(rol)
})

const pestana = ref(puedeCrearPedido.value ? 'crear' : 'tablero')
const pedidos = ref([])
const productos = ref([])
const mesas = ref([])
const clientes = ref([])
const busquedaProd = ref('')
const busquedaPedidos = ref('')
const paginaPedidos = ref(1)
const tamanoPedidos = ref(10)
const carrito = ref([])
const guardando = ref(false)
const errorMesa = ref('')

const formPedido = reactive({
  mesa_id: 0,
  cliente_id: 1
})

const mesaSeleccionadaObj = computed(() => {
  return mesas.value.find((m) => Number(m.id_mesa) === Number(formPedido.mesa_id)) || null
})

const mesaSeleccionadaOcupada = computed(() => {
  return mesaSeleccionadaObj.value?.estado === 'ocupada'
})

function validarMesaSeleccionada() {
  errorMesa.value = ''
  if (!mesaSeleccionadaObj.value) {
    errorMesa.value = 'Selecciona una mesa disponible.'
  } else if (mesaSeleccionadaObj.value.estado === 'ocupada') {
    errorMesa.value = `La Mesa #${mesaSeleccionadaObj.value.numero_mesa} ya se encuentra ocupada y no se puede volver a ocupar.`
  }
}

const columnasTablero = [
  { estado_id: 1, titulo: '1. Pendientes', icono: 'bi-hourglass-split', colorTexto: 'text-warning', badgeClass: 'bg-warning text-dark' },
  { estado_id: 2, titulo: '2. En Preparación', icono: 'bi-fire', colorTexto: 'text-danger', badgeClass: 'bg-danger text-white' },
  { estado_id: 3, titulo: '3. Listos para Servir', icono: 'bi-check2-circle', colorTexto: 'text-success', badgeClass: 'bg-success text-white' }
]

const productosCatalogoFiltrados = computed(() => {
  const q = busquedaProd.value.trim().toLowerCase()
  if (!q) return productos.value
  return productos.value.filter((p) => p.nombre.toLowerCase().includes(q))
})

const pedidosFiltrados = computed(() => {
  const q = busquedaPedidos.value.trim().toLowerCase()
  if (!q) return pedidos.value
  return pedidos.value.filter((p) => {
    const prodTexto = (p.detalles || []).map((d) => d.producto_nombre || '').join(' ').toLowerCase()
    return (
      String(p.id_pedido).includes(q) ||
      String(p.numero_mesa || '').includes(q) ||
      (p.cliente_nombre && p.cliente_nombre.toLowerCase().includes(q)) ||
      (p.empleado_nombre && p.empleado_nombre.toLowerCase().includes(q)) ||
      (p.nombre_estado && p.nombre_estado.toLowerCase().includes(q)) ||
      (p.metodo_pago && p.metodo_pago.toLowerCase().includes(q)) ||
      (p.fecha_pedido && p.fecha_pedido.toLowerCase().includes(q)) ||
      prodTexto.includes(q)
    )
  })
})

const pedidosPaginados = computed(() => {
  const inicio = (paginaPedidos.value - 1) * tamanoPedidos.value
  return pedidosFiltrados.value.slice(inicio, inicio + tamanoPedidos.value)
})

watch(busquedaPedidos, () => {
  paginaPedidos.value = 1
})

const subtotalCalculado = computed(() => {
  return carrito.value.reduce((acc, item) => acc + item.cantidad * item.precio_unitario, 0)
})

const descuentoCalculado = computed(() => {
  return carrito.value.reduce((acc, item) => acc + item.cantidad * item.descuento_unitario, 0)
})

const totalCalculado = computed(() => {
  return Math.max(0, subtotalCalculado.value - descuentoCalculado.value)
})

function agregarAlCarrito(prod) {
  const existente = carrito.value.find((i) => Number(i.producto_id) === Number(prod.id_producto))
  if (existente) {
    existente.cantidad += 1
  } else {
    carrito.value.push({
      producto_id: Number(prod.id_producto),
      nombre: prod.nombre,
      precio_unitario: Number(prod.precio),
      descuento_unitario: Number(prod.descuento_unitario || 0),
      cantidad: 1
    })
  }
}

function cambiarCantidad(idx, delta) {
  const nuevo = carrito.value[idx].cantidad + delta
  if (nuevo <= 0) {
    carrito.value.splice(idx, 1)
  } else {
    carrito.value[idx].cantidad = nuevo
  }
}

function obtenerPedidosPorEstado(estadoId) {
  return pedidos.value.filter((p) => Number(p.estado_id) === Number(estadoId))
}

function badgeEstadoPedido(estadoId) {
  const id = Number(estadoId)
  if (id === 1) return 'bg-warning text-dark'
  if (id === 2) return 'bg-info text-dark'
  if (id === 3) return 'bg-primary text-white'
  if (id === 4) return 'bg-success text-white'
  return 'bg-danger text-white'
}

async function cargarPedidos() {
  const res = await pedidosService.listar()
  if (res.success) {
    pedidos.value = res.data || []
  }
}

async function cargarCatalogos() {
  const promesas = [
    pedidosService.listar(),
    productosService.listar({ activos: 1 }),
    mesasService.listar()
  ]
  if (puedeCrearPedido.value) {
    promesas.push(clientesService.listar())
  }

  const [resPed, resProd, resMesas, resCli] = await Promise.all(promesas)
  if (resPed?.success) pedidos.value = resPed.data || []
  if (resProd?.success) productos.value = resProd.data || []
  if (resMesas?.success) {
    mesas.value = resMesas.data || []
    const libre = mesas.value.find((m) => m.estado === 'disponible') || mesas.value.find((m) => m.estado === 'reservada')
    if (libre) {
      formPedido.mesa_id = Number(libre.id_mesa)
      errorMesa.value = ''
    } else {
      formPedido.mesa_id = 0
      errorMesa.value = 'Todas las mesas se encuentran ocupadas en este momento.'
    }
  }
  if (resCli?.success) {
    clientes.value = (resCli.data || []).filter((c) => c.estado === 'activo')
  }
}

async function enviarPedido() {
  validarMesaSeleccionada()
  if (errorMesa.value || mesaSeleccionadaOcupada.value || !formPedido.mesa_id) {
    Swal.fire({
      icon: 'warning',
      title: 'Mesa no disponible',
      text: errorMesa.value || 'La mesa seleccionada ya está ocupada.',
      confirmButtonColor: '#6f4e37'
    })
    return
  }
  if (carrito.value.length === 0) return
  guardando.value = true
  try {
    const res = await pedidosService.guardar({
      mesa_id: formPedido.mesa_id,
      cliente_id: formPedido.cliente_id,
      items: carrito.value.map((i) => ({
        producto_id: i.producto_id,
        cantidad: i.cantidad
      }))
    })

    if (res.success) {
      await Swal.fire({
        icon: 'success',
        title: `¡Pedido #${res.data.id_pedido} Registrado!`,
        text: `Subtotal: $${Number(res.data.subtotal).toFixed(2)} | Descuento: -$${Number(res.data.descuento).toFixed(2)} | Total: $${Number(res.data.total).toFixed(2)} MXN`,
        confirmButtonColor: '#6f4e37'
      })
      carrito.value = []
      await cargarCatalogos()
      pestana.value = 'tablero'
    } else {
      Swal.fire({
        icon: 'error',
        title: 'No se pudo crear el pedido',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

async function avanzarEstado(pedido, nuevoEstadoId) {
  const res = await pedidosService.cambiarEstado(pedido.id_pedido, nuevoEstadoId)
  if (res.success) {
    Swal.fire({
      icon: 'success',
      title: 'Estado Actualizado',
      text: res.message,
      timer: 1800,
      showConfirmButton: false
    })
    await cargarPedidos()
  } else {
    Swal.fire({
      icon: 'warning',
      title: 'Operación Rechazada',
      text: res.message,
      confirmButtonColor: '#6f4e37'
    })
  }
}

let intervaloRefresco = null

onMounted(() => {
  cargarCatalogos()
  intervaloRefresco = setInterval(() => {
    cargarPedidos()
  }, 10000)
})

onUnmounted(() => {
  if (intervaloRefresco) clearInterval(intervaloRefresco)
})
</script>

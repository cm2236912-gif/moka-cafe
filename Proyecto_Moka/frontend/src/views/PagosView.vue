<template>
  <div>
    <div class="card-moka p-4 mb-4 no-print">
      <span class="badge badge-moka mb-1">CAJA Y LIQUIDACIÓN</span>
      <h3 class="h5 fw-bold mb-1">Registro de Pagos, Liberación de Mesas y Comprobantes</h3>
      <p class="text-muted small mb-0">
        Cobra pedidos pendientes indicando el método de pago (<strong>efectivo</strong>, <strong>tarjeta</strong> o <strong>transferencia</strong>), libera la mesa y genera el comprobante imprimible.
      </p>
    </div>

    <div class="row g-4">
      <!-- Columna izquierda: Pedidos pendientes de pago y cobro -->
      <div class="col-lg-5">
        <div class="card-moka p-4 no-print">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-cash-coin me-2 text-moka-brown"></i>Cobrar Pedido Pendiente
          </h4>

          <div v-if="pedidosPorCobrar.length === 0" class="alert alert-success small mb-0">
            <i class="bi bi-check-circle-fill me-2"></i>Todos los pedidos activos se encuentran pagados. Puedes crear uno nuevo en el módulo de Pedidos.
          </div>

          <form v-else @submit.prevent="procesarPago" novalidate>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Selecciona Pedido por Cobrar *</label>
              <select class="form-select" v-model.number="formPago.pedido_id" @change="sincronizarMontoPedido">
                <option v-for="p in pedidosPorCobrar" :key="p.id_pedido" :value="Number(p.id_pedido)">
                  Pedido #{{ p.id_pedido }} — Mesa #{{ p.numero_mesa }} ({{ p.cliente_nombre }}) — ${{ Number(p.total).toFixed(2) }} MXN
                </option>
              </select>
            </div>

            <!-- Resumen del pedido seleccionado -->
            <div class="p-3 rounded-3 bg-moka-beige mb-3" v-if="pedidoSeleccionado">
              <div class="d-flex justify-content-between small mb-1">
                <span>Cliente:</span>
                <strong>{{ pedidoSeleccionado.cliente_nombre }}</strong>
              </div>
              <div class="d-flex justify-content-between small mb-1">
                <span>Mesa / Estado:</span>
                <strong>Mesa #{{ pedidoSeleccionado.numero_mesa }} ({{ pedidoSeleccionado.nombre_estado }})</strong>
              </div>
              <div class="d-flex justify-content-between small mb-1">
                <span>Subtotal / Descuento:</span>
                <span>${{ Number(pedidoSeleccionado.subtotal).toFixed(2) }} / -${{ Number(pedidoSeleccionado.descuento).toFixed(2) }}</span>
              </div>
              <div class="d-flex justify-content-between h5 fw-bold text-moka-brown mb-0 pt-2 border-top">
                <span>Total del Pedido:</span>
                <span>${{ Number(pedidoSeleccionado.total).toFixed(2) }} MXN</span>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Método de Pago *</label>
                <select class="form-select" v-model="formPago.metodo_pago" @change="alCambiarMetodoPago">
                  <option value="efectivo">Efectivo</option>
                  <option value="tarjeta">Tarjeta</option>
                  <option value="transferencia">Transferencia</option>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Monto Recibido ($ MXN) *</label>
                <input
                  type="text"
                  inputmode="decimal"
                  class="form-control"
                  :class="{ 'is-invalid': errores.monto }"
                  :readonly="formPago.metodo_pago !== 'efectivo'"
                  v-model="formPago.monto"
                  @keydown="permitirSoloDecimalesKeydown($event, errores, 'monto')"
                  @input="formPago.monto = limpiarSoloDecimales(formPago.monto, errores, 'monto')"
                  required
                />
                <div class="invalid-feedback d-block" v-if="errores.monto">{{ errores.monto }}</div>
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 bg-light border mb-3" v-if="pedidoSeleccionado">
              <span class="small fw-semibold">Cambio a entregar al cliente:</span>
              <span class="h6 fw-bold mb-0" :class="cambioCalculado >= 0 ? 'text-success' : 'text-danger'">
                ${{ cambioCalculado.toFixed(2) }} MXN
              </span>
            </div>

            <button
              type="submit"
              class="btn btn-moka w-100 py-2"
              :disabled="guardando || cambioCalculado < 0"
            >
              <span v-if="guardando" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-check-circle-fill me-1"></i>
              Confirmar Pago y Liberar Mesa
            </button>
          </form>
        </div>

        <!-- Comprobante de Pago Completo e Imprimible de forma aislada -->
        <div class="card-moka p-4 mt-4 border-2 border-success" v-if="comprobanteActivo">
          <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <span class="badge bg-success">COMPROBANTE OFICIAL DE PAGO</span>
            <button type="button" class="btn-close" @click="comprobanteActivo = null"></button>
          </div>

          <div class="p-3 rounded-3 border bg-white font-monospace small" id="ticket-moka">
            <div class="text-center border-bottom pb-2 mb-2">
              <div class="fw-bold fs-5">☕ MOKA CAFÉ</div>
              <div class="text-muted">Cafetería de Especialidad</div>
              <div class="fw-semibold">Comprobante de Pago #{{ comprobanteActivo.id_pago }}</div>
            </div>

            <div class="mb-2 pb-2 border-bottom">
              <div class="d-flex justify-content-between">
                <span><strong>Pedido:</strong> #{{ comprobanteActivo.pedido_id }}</span>
                <span><strong>Mesa:</strong> #{{ comprobanteActivo.numero_mesa || '-' }}</span>
              </div>
              <div><strong>Fecha:</strong> {{ comprobanteActivo.fecha_pago }}</div>
              <div><strong>Cliente:</strong> {{ comprobanteActivo.cliente_nombre || 'Cliente de Mostrador' }}</div>
              <div v-if="comprobanteActivo.empleado_nombre"><strong>Atendió:</strong> {{ comprobanteActivo.empleado_nombre }}</div>
            </div>

            <!-- Desglose de productos del pedido -->
            <table class="table table-sm table-borderless mb-2" style="font-size: 0.82rem;">
              <thead class="border-bottom">
                <tr>
                  <th>Cant</th>
                  <th>Producto</th>
                  <th class="text-end">P.U.</th>
                  <th class="text-end">Importe</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, i) in comprobanteActivo.detalles || []" :key="i">
                  <td>{{ item.cantidad }}</td>
                  <td>{{ item.producto_nombre }}</td>
                  <td class="text-end">${{ Number(item.precio_unitario).toFixed(2) }}</td>
                  <td class="text-end fw-semibold">${{ Number(item.subtotal).toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>

            <div class="border-top pt-2">
              <div class="d-flex justify-content-between">
                <span>Subtotal:</span>
                <span>${{ Number(comprobanteActivo.subtotal ?? comprobanteActivo.monto).toFixed(2) }} MXN</span>
              </div>
              <div v-if="Number(comprobanteActivo.descuento || 0) > 0" class="d-flex justify-content-between text-success">
                <span>Descuento:</span>
                <span>-${{ Number(comprobanteActivo.descuento).toFixed(2) }} MXN</span>
              </div>
              <div class="d-flex justify-content-between fw-bold fs-6 border-top mt-1 pt-1">
                <span>TOTAL PAGADO:</span>
                <span>${{ Number(comprobanteActivo.monto).toFixed(2) }} MXN</span>
              </div>
              <div class="d-flex justify-content-between mt-1">
                <span>Método de Pago:</span>
                <span class="text-uppercase fw-semibold">{{ comprobanteActivo.metodo_pago }}</span>
              </div>
              <div v-if="comprobanteActivo.monto_recibido !== undefined && comprobanteActivo.metodo_pago === 'efectivo'" class="d-flex justify-content-between">
                <span>Recibido:</span>
                <span>${{ Number(comprobanteActivo.monto_recibido).toFixed(2) }} MXN</span>
              </div>
              <div v-if="comprobanteActivo.cambio !== undefined && comprobanteActivo.metodo_pago === 'efectivo'" class="d-flex justify-content-between">
                <span>Cambio entregado:</span>
                <span>${{ Number(comprobanteActivo.cambio).toFixed(2) }} MXN</span>
              </div>
            </div>

            <div class="text-center border-top mt-2 pt-2 text-muted" style="font-size: 0.78rem;">
              ¡Gracias por su preferencia! · Moka Café
            </div>
          </div>

          <div class="d-flex gap-2 mt-3 no-print">
            <button type="button" class="btn btn-sm btn-moka flex-grow-1" @click="imprimirSoloTicket">
              <i class="bi bi-printer-fill me-1"></i>Imprimir Ticket
            </button>
            <a
              :href="urlTicketPdf"
              target="_blank"
              class="btn btn-sm btn-danger flex-grow-1"
            >
              <i class="bi bi-file-earmark-pdf-fill me-1"></i>Abrir Ticket PDF
            </a>
          </div>
        </div>
      </div>

      <!-- Columna derecha: Historial de Pagos Registrados -->
      <div class="col-lg-7 no-print">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              Historial de Pagos Liquidados ({{ pagosFiltrados.length }})
            </h4>
            <div class="input-group input-group-sm" style="max-width: 260px;">
              <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
              <input
                type="text"
                class="form-control"
                placeholder="Buscar cliente, folio, método..."
                v-model="busquedaPagos"
              />
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Folio Pago</th>
                  <th>Pedido / Mesa</th>
                  <th>Cliente</th>
                  <th>Método</th>
                  <th class="text-end">Monto</th>
                  <th>Fecha</th>
                  <th class="text-center">Estado</th>
                  <th class="text-end">Ticket</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="pagosPaginados.length === 0">
                  <td colspan="8" class="text-center text-muted py-4">
                    No se encontraron pagos que coincidan con la búsqueda.
                  </td>
                </tr>
                <tr v-for="pg in pagosPaginados" :key="pg.id_pago">
                  <td class="fw-bold text-moka-brown">#{{ pg.id_pago }}</td>
                  <td>
                    <span class="fw-semibold">Pedido #{{ pg.pedido_id }}</span>
                    <small class="text-muted d-block">Mesa #{{ pg.numero_mesa }}</small>
                  </td>
                  <td>{{ pg.cliente_nombre }}</td>
                  <td>
                    <span class="badge badge-moka text-uppercase">{{ pg.metodo_pago }}</span>
                  </td>
                  <td class="text-end fw-bold text-success">${{ Number(pg.monto).toFixed(2) }}</td>
                  <td class="small">{{ pg.fecha_pago }}</td>
                  <td class="text-center">
                    <span class="badge bg-success-subtle text-success">{{ pg.estado }}</span>
                  </td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-dark"
                      title="Ver e imprimir comprobante"
                      @click="comprobanteActivo = pg"
                    >
                      <i class="bi bi-receipt"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <TablePagination
            :total-items="pagosFiltrados.length"
            v-model:current-page="paginaPagos"
            v-model:page-size="tamanoPagos"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { pagosService, pedidosService } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import { permitirSoloDecimalesKeydown, limpiarSoloDecimales } from '../utils/validaciones'

const pagos = ref([])
const todosPedidos = ref([])
const busquedaPagos = ref('')
const paginaPagos = ref(1)
const tamanoPagos = ref(10)
const guardando = ref(false)
const comprobanteActivo = ref(null)
const errores = reactive({})

const pagosFiltrados = computed(() => {
  const q = busquedaPagos.value.trim().toLowerCase()
  if (!q) return pagos.value
  return pagos.value.filter(
    (pg) =>
      String(pg.id_pago).includes(q) ||
      String(pg.pedido_id).includes(q) ||
      String(pg.numero_mesa || '').includes(q) ||
      (pg.cliente_nombre && pg.cliente_nombre.toLowerCase().includes(q)) ||
      (pg.metodo_pago && pg.metodo_pago.toLowerCase().includes(q)) ||
      (pg.fecha_pago && pg.fecha_pago.toLowerCase().includes(q))
  )
})

const pagosPaginados = computed(() => {
  const inicio = (paginaPagos.value - 1) * tamanoPagos.value
  return pagosFiltrados.value.slice(inicio, inicio + tamanoPagos.value)
})

watch(busquedaPagos, () => {
  paginaPagos.value = 1
})

const formPago = reactive({
  pedido_id: 0,
  metodo_pago: 'efectivo',
  monto: '0.00'
})

const pedidosPorCobrar = computed(() => {
  return todosPedidos.value.filter((p) => !p.pagado && Number(p.estado_id) !== 5)
})

const pedidoSeleccionado = computed(() => {
  return pedidosPorCobrar.value.find((p) => Number(p.id_pedido) === Number(formPago.pedido_id)) || null
})

const cambioCalculado = computed(() => {
  if (!pedidoSeleccionado.value) return 0
  return Number(formPago.monto || 0) - Number(pedidoSeleccionado.value.total)
})

const urlTicketPdf = computed(() => {
  if (!comprobanteActivo.value) return '#'
  const recibido = comprobanteActivo.value.monto_recibido ?? comprobanteActivo.value.monto
  return pagosService.urlComprobantePdf(comprobanteActivo.value.id_pago, recibido)
})

function sincronizarMontoPedido() {
  if (pedidoSeleccionado.value) {
    formPago.monto = Number(pedidoSeleccionado.value.total).toFixed(2)
  }
}

function alCambiarMetodoPago() {
  if (formPago.metodo_pago !== 'efectivo' && pedidoSeleccionado.value) {
    formPago.monto = Number(pedidoSeleccionado.value.total).toFixed(2)
  }
}

async function cargarDatos() {
  const [resPagos, resPedidos] = await Promise.all([
    pagosService.listar(),
    pedidosService.listar()
  ])
  if (resPagos.success) pagos.value = resPagos.data || []
  if (resPedidos.success) {
    todosPedidos.value = resPedidos.data || []
    if (pedidosPorCobrar.value.length > 0) {
      formPago.pedido_id = Number(pedidosPorCobrar.value[0].id_pedido)
      formPago.monto = Number(pedidosPorCobrar.value[0].total).toFixed(2)
    }
  }
}

async function procesarPago() {
  if (!pedidoSeleccionado.value) return
  const montoNumerico = Number(formPago.monto)
  if (!Number.isFinite(montoNumerico) || montoNumerico < Number(pedidoSeleccionado.value.total)) {
    Swal.fire({
      icon: 'warning',
      title: 'Monto inválido',
      text: 'El monto recibido debe ser un número mayor o igual al total del pedido.',
      confirmButtonColor: '#6f4e37'
    })
    return
  }

  guardando.value = true
  try {
    const res = await pagosService.guardar({
      pedido_id: formPago.pedido_id,
      metodo_pago: formPago.metodo_pago,
      monto: montoNumerico
    })

    if (res.success) {
      comprobanteActivo.value = res.data

      Swal.fire({
        icon: 'success',
        title: '¡Pago Registrado!',
        text: `${res.message} Cambio: $${Number(res.data.cambio || 0).toFixed(2)} MXN`,
        confirmButtonColor: '#6f4e37'
      })

      await cargarDatos()
    } else {
      Swal.fire({
        icon: 'error',
        title: 'No se pudo registrar el pago',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

/**
 * Abre una ventana de impresión limpia exclusivamente con el ticket/comprobante de pago,
 * evitando que se imprima el menú lateral, encabezados o formularios del sistema.
 */
function imprimirSoloTicket() {
  if (!comprobanteActivo.value) return
  const c = comprobanteActivo.value

  const filas = (c.detalles || [])
    .map(
      (d) => `
      <tr>
        <td>${d.cantidad}</td>
        <td>${d.producto_nombre}</td>
        <td style="text-align:right;">$${Number(d.precio_unitario).toFixed(2)}</td>
        <td style="text-align:right;">$${Number(d.subtotal).toFixed(2)}</td>
      </tr>`
    )
    .join('')

  const ventana = window.open('', '_blank', 'width=420,height=680')
  if (!ventana) {
    window.open(urlTicketPdf.value, '_blank')
    return
  }

  ventana.document.write(`<!DOCTYPE html>
  <html lang="es">
  <head>
    <meta charset="UTF-8" />
    <title>Comprobante de Pago #${c.id_pago} - Moka Café</title>
    <style>
      @page { size: 80mm auto; margin: 4mm; }
      body { font-family: 'Courier New', Courier, monospace; width: 300px; margin: 0 auto; color: #111; font-size: 12px; }
      .center { text-align: center; }
      .line { border-top: 1px dashed #333; margin: 8px 0; }
      table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
      th, td { padding: 3px 0; }
      .row { display: flex; justify-content: space-between; margin: 2px 0; }
      .total { font-size: 14px; font-weight: bold; }
    </style>
  </head>
  <body>
    <div class="center">
      <div style="font-size:17px;font-weight:bold;">MOKA CAFÉ</div>
      <div>Cafetería de Especialidad</div>
      <div style="font-weight:bold;margin-top:4px;">COMPROBANTE DE PAGO #${c.id_pago}</div>
    </div>
    <div class="line"></div>
    <div class="row"><span>Pedido: #${c.pedido_id}</span><span>Mesa: #${c.numero_mesa || '-'}</span></div>
    <div>Fecha: ${c.fecha_pago || ''}</div>
    <div>Cliente: ${c.cliente_nombre || 'Cliente de Mostrador'}</div>
    ${c.empleado_nombre ? `<div>Atendió: ${c.empleado_nombre}</div>` : ''}
    <div class="line"></div>
    <table>
      <thead>
        <tr style="border-bottom:1px solid #333;">
          <th style="text-align:left;">Cant</th>
          <th style="text-align:left;">Producto</th>
          <th style="text-align:right;">P.U.</th>
          <th style="text-align:right;">Importe</th>
        </tr>
      </thead>
      <tbody>${filas}</tbody>
    </table>
    <div class="line"></div>
    <div class="row"><span>Subtotal:</span><span>$${Number(c.subtotal ?? c.monto).toFixed(2)} MXN</span></div>
    ${Number(c.descuento || 0) > 0 ? `<div class="row"><span>Descuento:</span><span>-$${Number(c.descuento).toFixed(2)} MXN</span></div>` : ''}
    <div class="row total"><span>TOTAL PAGADO:</span><span>$${Number(c.monto).toFixed(2)} MXN</span></div>
    <div class="row"><span>Método de pago:</span><span>${String(c.metodo_pago).toUpperCase()}</span></div>
    ${c.monto_recibido !== undefined && c.metodo_pago === 'efectivo' ? `<div class="row"><span>Recibido:</span><span>$${Number(c.monto_recibido).toFixed(2)} MXN</span></div>` : ''}
    ${c.cambio !== undefined && c.metodo_pago === 'efectivo' ? `<div class="row"><span>Cambio:</span><span>$${Number(c.cambio).toFixed(2)} MXN</span></div>` : ''}
    <div class="line"></div>
    <div class="center" style="margin-top:8px;">¡Gracias por su preferencia!<br/>Vuelva pronto a Moka Café</div>
    <script>
      window.onload = function() { window.focus(); window.print(); };
    <\/script>
  </body>
  </html>`)
  ventana.document.close()
}

onMounted(() => {
  cargarDatos()
})
</script>

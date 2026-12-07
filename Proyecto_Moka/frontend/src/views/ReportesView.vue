<template>
  <div>
    <!-- Encabezado y Filtros de Fecha con Exportación a PDF y Excel -->
    <div class="card-moka p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
          <span class="badge badge-moka mb-1">ESTADÍSTICAS Y EXPORTACIÓN</span>
          <h3 class="h5 fw-bold mb-1">Reportes Ejecutivos de Ventas e Inventario</h3>
          <p class="text-muted small mb-0">
            Consulta las ventas cobradas por rango de fechas, analiza los productos más vendidos y descarga tus reportes en PDF o Excel.
          </p>
        </div>

        <!-- Botones de exportación directa a PDF y Excel -->
        <div class="d-flex gap-2">
          <a
            :href="urlPdf"
            target="_blank"
            class="btn btn-sm btn-danger d-flex align-items-center gap-1"
          >
            <i class="bi bi-file-earmark-pdf-fill"></i>
            <span>Exportar PDF</span>
          </a>
          <a
            :href="urlExcel"
            target="_blank"
            class="btn btn-sm btn-success d-flex align-items-center gap-1"
          >
            <i class="bi bi-file-earmark-excel-fill"></i>
            <span>Exportar Excel</span>
          </a>
        </div>
      </div>

      <!-- Formulario de Filtro de Fechas -->
      <form @submit.prevent="consultarReporte" class="row g-3 align-items-end p-3 rounded-3 bg-moka-beige">
        <div class="col-sm-4 col-md-3">
          <label class="form-label small fw-semibold mb-1">Fecha Inicio</label>
          <input type="date" class="form-control form-control-sm" v-model="filtros.fecha_inicio" />
        </div>
        <div class="col-sm-4 col-md-3">
          <label class="form-label small fw-semibold mb-1">Fecha Fin</label>
          <input type="date" class="form-control form-control-sm" v-model="filtros.fecha_fin" />
        </div>
        <div class="col-sm-4 col-md-6 d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-sm btn-moka px-3" :disabled="cargando">
            <i class="bi bi-funnel-fill me-1"></i>Aplicar Filtro
          </button>
          <button type="button" class="btn btn-sm btn-outline-secondary" @click="limpiarFiltros">
            Todo el Historial
          </button>
        </div>
      </form>
    </div>

    <!-- Tarjetas Resumen del Periodo Filtrado -->
    <div class="row g-3 mb-4" v-if="reporte">
      <div class="col-sm-6 col-lg-3">
        <StatCard
          titulo="Ventas del Periodo"
          :valor="'$' + Number(reporte.total_ventas).toFixed(2) + ' MXN'"
          subtitulo="Suma de pagos liquidados"
          icono="bi-currency-dollar"
          variante="success"
        />
      </div>
      <div class="col-sm-6 col-lg-3">
        <StatCard
          titulo="Número de Pedidos Pagados"
          :valor="reporte.num_pedidos"
          subtitulo="Órdenes no canceladas"
          icono="bi-receipt"
          variante="moka"
        />
      </div>
      <div class="col-sm-6 col-lg-3">
        <StatCard
          titulo="Ticket Promedio por Pedido"
          :valor="'$' + Number(reporte.ticket_promedio || 0).toFixed(2) + ' MXN'"
          subtitulo="Promedio de consumo"
          icono="bi-graph-up-arrow"
          variante="primary"
        />
      </div>
      <div class="col-sm-6 col-lg-3">
        <StatCard
          titulo="Ingredientes por Reponer"
          :valor="reporte.ingredientes_bajos?.length || 0"
          subtitulo="Insumos con stock bajo"
          icono="bi-box-seam-fill"
          :variante="(reporte.ingredientes_bajos?.length || 0) > 0 ? 'danger' : 'success'"
        />
      </div>
    </div>

    <!-- Gráficas Estadísticas Interactivas -->
    <div class="row g-4 mb-4" v-show="reporte">
      <div class="col-lg-6">
        <div class="card-moka p-4 h-100">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-bar-chart-line-fill text-moka-brown me-2"></i>Ventas Cobradas por Fecha
          </h4>
          <div style="height: 260px;">
            <canvas ref="canvasVentasFecha"></canvas>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card-moka p-4 h-100">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-award-fill text-moka-brown me-2"></i>Unidades Vendidas por Producto
          </h4>
          <div style="height: 260px;">
            <canvas ref="canvasUnidadesProd"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabla 1: Detalle Histórico de Ventas del Periodo con Buscador -->
    <div class="card-moka p-4 mb-4" v-if="reporte">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          <i class="bi bi-table me-2 text-moka-brown"></i>Detalle de Ventas Pagadas ({{ detalleFiltrado.length }})
        </h4>
        <div class="input-group input-group-sm" style="max-width: 280px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar cliente, empleado, método..."
            v-model="busquedaDetalle"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Folio Pedido</th>
              <th>Fecha Pedido</th>
              <th>Cliente</th>
              <th>Atendió</th>
              <th>Mesa</th>
              <th>Método</th>
              <th class="text-end">Subtotal</th>
              <th class="text-end">Descuento</th>
              <th class="text-end">Total Pagado</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="detallePaginado.length === 0">
              <td colspan="9" class="text-center text-muted py-4">
                No se encontraron ventas que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="v in detallePaginado" :key="v.id_pedido">
              <td class="fw-bold text-moka-brown">#{{ v.id_pedido }}</td>
              <td class="small">{{ v.fecha_pedido }}</td>
              <td class="fw-semibold">{{ v.cliente_nombre }}</td>
              <td class="small">{{ v.empleado_nombre }}</td>
              <td><span class="badge badge-moka">Mesa #{{ v.numero_mesa }}</span></td>
              <td><span class="badge bg-success-subtle text-success text-uppercase">{{ v.metodo_pago }}</span></td>
              <td class="text-end">${{ Number(v.subtotal).toFixed(2) }}</td>
              <td class="text-end text-success">-${{ Number(v.descuento).toFixed(2) }}</td>
              <td class="text-end fw-bold text-moka-brown">${{ Number(v.monto_pagado).toFixed(2) }} MXN</td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="detalleFiltrado.length"
        v-model:current-page="paginaDetalle"
        v-model:page-size="tamanoDetalle"
      />
    </div>

    <!-- Tablas 2 y 3: Productos Más Vendidos e Ingredientes por Reponer -->
    <div class="row g-4" v-if="reporte">
      <div class="col-lg-6">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              <i class="bi bi-trophy-fill text-warning me-2"></i>Ranking de Productos ({{ topFiltrados.length }})
            </h4>
            <div class="input-group input-group-sm" style="max-width: 210px;">
              <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
              <input
                type="text"
                class="form-control"
                placeholder="Buscar producto..."
                v-model="busquedaTop"
              />
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Producto</th>
                  <th>Categoría</th>
                  <th class="text-center">Unidades</th>
                  <th class="text-end">Ingresos (MXN)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="topPaginados.length === 0">
                  <td colspan="5" class="text-center text-muted py-3">Sin resultados.</td>
                </tr>
                <tr v-for="(p, idx) in topPaginados" :key="p.id_producto">
                  <td class="fw-bold text-moka-brown">{{ (paginaTop - 1) * tamanoTop + idx + 1 }}</td>
                  <td class="fw-semibold">{{ p.nombre }}</td>
                  <td><span class="badge badge-moka">{{ p.categoria }}</span></td>
                  <td class="text-center fw-bold">{{ p.total_unidades }}</td>
                  <td class="text-end fw-bold text-success">${{ Number(p.total_ingresos).toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <TablePagination
            :total-items="topFiltrados.length"
            v-model:current-page="paginaTop"
            v-model:page-size="tamanoTop"
          />
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Ingredientes por Reponer ({{ ingBajosFiltrados.length }})
            </h4>
            <div class="input-group input-group-sm" style="max-width: 210px;">
              <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
              <input
                type="text"
                class="form-control"
                placeholder="Buscar ingrediente..."
                v-model="busquedaIngBajos"
              />
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Ingrediente</th>
                  <th>Unidad</th>
                  <th class="text-end">Stock Actual</th>
                  <th class="text-end">Stock Mínimo</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="ingBajosPaginados.length === 0">
                  <td colspan="4" class="text-center text-muted py-3">Sin resultados.</td>
                </tr>
                <tr v-for="ing in ingBajosPaginados" :key="ing.id_ingrediente">
                  <td class="fw-semibold">{{ ing.nombre }}</td>
                  <td>{{ ing.unidad_medida }}</td>
                  <td class="text-end fw-bold text-danger">{{ Number(ing.stock_actual).toFixed(2) }}</td>
                  <td class="text-end text-muted">{{ Number(ing.stock_minimo).toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <TablePagination
            :total-items="ingBajosFiltrados.length"
            v-model:current-page="paginaIngBajos"
            v-model:page-size="tamanoIngBajos"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import Chart from 'chart.js/auto'
import Swal from 'sweetalert2'
import { reportesService } from '../services/api'
import StatCard from '../components/common/StatCard.vue'
import TablePagination from '../components/common/TablePagination.vue'

const cargando = ref(false)
const reporte = ref(null)
const busquedaDetalle = ref('')
const paginaDetalle = ref(1)
const tamanoDetalle = ref(10)
const busquedaTop = ref('')
const paginaTop = ref(1)
const tamanoTop = ref(5)
const busquedaIngBajos = ref('')
const paginaIngBajos = ref(1)
const tamanoIngBajos = ref(5)
const canvasVentasFecha = ref(null)
const canvasUnidadesProd = ref(null)

let chartFecha = null
let chartProd = null

const filtros = reactive({
  fecha_inicio: '',
  fecha_fin: ''
})

const urlPdf = computed(() => {
  return reportesService.urlExportarPdf(filtros.fecha_inicio, filtros.fecha_fin)
})

const urlExcel = computed(() => {
  return reportesService.urlExportarExcel(filtros.fecha_inicio, filtros.fecha_fin)
})

const detalleFiltrado = computed(() => {
  const lista = reporte.value?.detalle || []
  const q = busquedaDetalle.value.trim().toLowerCase()
  if (!q) return lista
  return lista.filter(
    (v) =>
      String(v.id_pedido).includes(q) ||
      (v.cliente_nombre && v.cliente_nombre.toLowerCase().includes(q)) ||
      (v.empleado_nombre && v.empleado_nombre.toLowerCase().includes(q)) ||
      (v.metodo_pago && v.metodo_pago.toLowerCase().includes(q)) ||
      (v.fecha_pedido && v.fecha_pedido.toLowerCase().includes(q))
  )
})

const detallePaginado = computed(() => {
  const inicio = (paginaDetalle.value - 1) * tamanoDetalle.value
  return detalleFiltrado.value.slice(inicio, inicio + tamanoDetalle.value)
})

const topFiltrados = computed(() => {
  const lista = reporte.value?.top_productos || []
  const q = busquedaTop.value.trim().toLowerCase()
  if (!q) return lista
  return lista.filter(
    (p) =>
      (p.nombre && p.nombre.toLowerCase().includes(q)) ||
      (p.categoria && p.categoria.toLowerCase().includes(q))
  )
})

const topPaginados = computed(() => {
  const inicio = (paginaTop.value - 1) * tamanoTop.value
  return topFiltrados.value.slice(inicio, inicio + tamanoTop.value)
})

const ingBajosFiltrados = computed(() => {
  const lista = reporte.value?.ingredientes_bajos || []
  const q = busquedaIngBajos.value.trim().toLowerCase()
  if (!q) return lista
  return lista.filter(
    (ing) =>
      (ing.nombre && ing.nombre.toLowerCase().includes(q)) ||
      (ing.unidad_medida && ing.unidad_medida.toLowerCase().includes(q))
  )
})

const ingBajosPaginados = computed(() => {
  const inicio = (paginaIngBajos.value - 1) * tamanoIngBajos.value
  return ingBajosFiltrados.value.slice(inicio, inicio + tamanoIngBajos.value)
})

watch(busquedaDetalle, () => {
  paginaDetalle.value = 1
})
watch(busquedaTop, () => {
  paginaTop.value = 1
})
watch(busquedaIngBajos, () => {
  paginaIngBajos.value = 1
})

function actualizarGraficas() {
  if (!reporte.value) return
  if (chartFecha) chartFecha.destroy()
  if (chartProd) chartProd.destroy()

  const etiquetasFecha = (reporte.value.ventas_por_dia || []).map((d) => d.fecha)
  const valoresFecha = (reporte.value.ventas_por_dia || []).map((d) => Number(d.total_dia))

  if (canvasVentasFecha.value) {
    chartFecha = new Chart(canvasVentasFecha.value, {
      type: 'bar',
      data: {
        labels: etiquetasFecha,
        datasets: [
          {
            label: 'Total Vendido ($ MXN)',
            data: valoresFecha,
            backgroundColor: '#3c2415',
            borderRadius: 8
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false
      }
    })
  }

  const etiquetasProd = (reporte.value.top_productos || []).map((p) => p.nombre)
  const unidadesProd = (reporte.value.top_productos || []).map((p) => Number(p.total_unidades))

  if (canvasUnidadesProd.value) {
    chartProd = new Chart(canvasUnidadesProd.value, {
      type: 'bar',
      data: {
        labels: etiquetasProd,
        datasets: [
          {
            label: 'Unidades Vendidas',
            data: unidadesProd,
            backgroundColor: '#c89d66',
            borderRadius: 8
          }
        ]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false
      }
    })
  }
}

async function consultarReporte() {
  if (filtros.fecha_inicio && filtros.fecha_fin && filtros.fecha_inicio > filtros.fecha_fin) {
    Swal.fire({
      icon: 'warning',
      title: 'Rango de fechas inválido',
      text: 'La fecha inicial no puede ser mayor a la fecha final.',
      confirmButtonColor: '#6f4e37'
    })
    return
  }

  cargando.value = true
  try {
    const res = await reportesService.ventas(filtros.fecha_inicio, filtros.fecha_fin)
    if (res.success) {
      reporte.value = res.data
      await nextTick()
      actualizarGraficas()
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error en reporte',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    cargando.value = false
  }
}

function limpiarFiltros() {
  filtros.fecha_inicio = ''
  filtros.fecha_fin = ''
  consultarReporte()
}

onMounted(() => {
  consultarReporte()
})

onUnmounted(() => {
  if (chartFecha) chartFecha.destroy()
  if (chartProd) chartProd.destroy()
})
</script>

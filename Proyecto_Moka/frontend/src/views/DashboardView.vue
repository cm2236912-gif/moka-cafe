<template>
  <div>
    <!-- Banner de bienvenida con el rol activo -->
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-2">PANEL PRINCIPAL</span>
        <h3 class="h4 fw-bold mb-1">
          Hola, {{ authStore.usuario?.nombre }}
        </h3>
        <p class="text-muted small mb-0">
          Resumen general de ventas, pedidos, ocupación de mesas y estado del inventario de la cafetería.
        </p>
      </div>
      <button class="btn btn-sm btn-moka mt-3 mt-md-0" @click="cargarDashboard" :disabled="cargando">
        <i class="bi bi-arrow-clockwise me-1"></i>
        {{ cargando ? 'Actualizando...' : 'Actualizar Indicadores' }}
      </button>
    </div>

    <!-- 8 Tarjetas de indicadores generales -->
    <div class="row g-3 mb-4" v-if="resumen">
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Total de Ventas Cobradas"
          :valor="'$' + Number(resumen.total_ventas).toFixed(2) + ' MXN'"
          :subtitulo="resumen.total_pagos + ' pagos liquidados'"
          icono="bi-cash-stack"
          variante="success"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Total de Pedidos"
          :valor="resumen.total_pedidos"
          :subtitulo="resumen.pedidos_pendientes + ' pedidos en preparación o pendientes'"
          icono="bi-receipt-cutoff"
          variante="moka"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Productos Activos en Menú"
          :valor="resumen.productos_activos"
          subtitulo="Disponibles para venta"
          icono="bi-cup-hot-fill"
          variante="primary"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Clientes Registrados"
          :valor="resumen.clientes_activos"
          subtitulo="Clientes con cuenta activa"
          icono="bi-people-fill"
          variante="moka"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Mesas Disponibles"
          :valor="resumen.mesas_disponibles"
          subtitulo="Listas para asignar"
          icono="bi-check-circle-fill"
          variante="success"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Mesas Ocupadas / Reservadas"
          :valor="resumen.mesas_ocupadas + ' / ' + resumen.mesas_reservadas"
          subtitulo="Ocupadas vs. Reservadas hoy"
          icono="bi-grid-3x3-gap-fill"
          variante="warning"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Pedidos Pendientes en Barra"
          :valor="resumen.pedidos_pendientes"
          subtitulo="Órdenes en atención"
          icono="bi-fire"
          variante="warning"
        />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard
          titulo="Ingredientes con Stock Bajo"
          :valor="resumen.alertas_stock_bajo"
          subtitulo="Insumos por debajo del mínimo"
          icono="bi-exclamation-triangle-fill"
          :variante="resumen.alertas_stock_bajo > 0 ? 'danger' : 'success'"
        />
      </div>
    </div>

    <!-- Gráficas Estadísticas -->
    <div class="row g-4 mb-4" v-show="resumen">
      <div class="col-lg-7">
        <div class="card-moka p-4 h-100">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-bar-chart-fill text-moka-brown me-2"></i>Ventas por Día
          </h4>
          <div style="height: 250px;">
            <canvas ref="canvasVentasDia"></canvas>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card-moka p-4 h-100">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-pie-chart-fill text-moka-brown me-2"></i>Ingresos por Producto Más Vendido
          </h4>
          <div style="height: 250px;">
            <canvas ref="canvasTopProductos"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Tablas de Alertas de Stock Bajo y Productos Más Vendidos -->
    <div class="row g-4" v-if="resumen">
      <div class="col-lg-6">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              <i class="bi bi-exclamation-octagon-fill text-danger me-2"></i>Alertas de Ingredientes ({{ alertasFiltradas.length }})
            </h4>
            <div class="input-group input-group-sm" style="max-width: 210px;">
              <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
              <input
                type="text"
                class="form-control"
                placeholder="Buscar ingrediente..."
                v-model="busquedaAlertas"
              />
            </div>
          </div>

          <div v-if="resumen.ingredientes_bajos?.length === 0" class="text-muted small py-3 text-center">
            Todos los ingredientes tienen existencias suficientes por encima del stock mínimo.
          </div>

          <div v-else>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Ingrediente</th>
                    <th class="text-end">Stock Actual</th>
                    <th class="text-end">Stock Mínimo</th>
                    <th class="text-center">Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="alertasPaginadas.length === 0">
                    <td colspan="4" class="text-center text-muted py-3">Sin coincidencias.</td>
                  </tr>
                  <tr v-for="ing in alertasPaginadas" :key="ing.id_ingrediente">
                    <td class="fw-semibold">{{ ing.nombre }}</td>
                    <td class="text-end text-danger fw-bold">{{ ing.stock_actual }} {{ ing.unidad_medida }}</td>
                    <td class="text-end text-muted">{{ ing.stock_minimo }} {{ ing.unidad_medida }}</td>
                    <td class="text-center">
                      <span class="badge bg-danger-subtle text-danger">Por reponer</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <TablePagination
              :total-items="alertasFiltradas.length"
              v-model:current-page="paginaAlertas"
              v-model:page-size="tamanoAlertas"
            />
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              <i class="bi bi-trophy-fill text-warning me-2"></i>Productos Más Vendidos ({{ topFiltrados.length }})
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
                  <th>Producto</th>
                  <th>Categoría</th>
                  <th class="text-center">Unidades</th>
                  <th class="text-end">Ingresos (MXN)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="topPaginados.length === 0">
                  <td colspan="4" class="text-center text-muted py-3">Sin coincidencias.</td>
                </tr>
                <tr v-for="prod in topPaginados" :key="prod.id_producto">
                  <td class="fw-semibold">{{ prod.nombre }}</td>
                  <td><span class="badge badge-moka">{{ prod.categoria }}</span></td>
                  <td class="text-center fw-bold">{{ prod.total_unidades }}</td>
                  <td class="text-end fw-semibold text-moka-brown">${{ Number(prod.total_ingresos).toFixed(2) }}</td>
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
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import Chart from 'chart.js/auto'
import { dashboardService } from '../services/api'
import { authStore } from '../stores/auth'
import StatCard from '../components/common/StatCard.vue'
import TablePagination from '../components/common/TablePagination.vue'

const cargando = ref(false)
const resumen = ref(null)
const busquedaAlertas = ref('')
const paginaAlertas = ref(1)
const tamanoAlertas = ref(5)
const busquedaTop = ref('')
const paginaTop = ref(1)
const tamanoTop = ref(5)
const canvasVentasDia = ref(null)
const canvasTopProductos = ref(null)

const alertasFiltradas = computed(() => {
  const lista = resumen.value?.ingredientes_bajos || []
  const q = busquedaAlertas.value.trim().toLowerCase()
  if (!q) return lista
  return lista.filter(
    (ing) =>
      (ing.nombre && ing.nombre.toLowerCase().includes(q)) ||
      (ing.unidad_medida && ing.unidad_medida.toLowerCase().includes(q))
  )
})

const alertasPaginadas = computed(() => {
  const inicio = (paginaAlertas.value - 1) * tamanoAlertas.value
  return alertasFiltradas.value.slice(inicio, inicio + tamanoAlertas.value)
})

const topFiltrados = computed(() => {
  const lista = resumen.value?.top_productos || []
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

watch(busquedaAlertas, () => {
  paginaAlertas.value = 1
})
watch(busquedaTop, () => {
  paginaTop.value = 1
})

let chartVentas = null
let chartTop = null

function renderizarGraficas() {
  if (!resumen.value) return

  if (chartVentas) chartVentas.destroy()
  if (chartTop) chartTop.destroy()

  const dias = (resumen.value.ventas_por_dia || []).map((d) => d.fecha)
  const montosDia = (resumen.value.ventas_por_dia || []).map((d) => Number(d.total_dia))

  if (canvasVentasDia.value) {
    chartVentas = new Chart(canvasVentasDia.value, {
      type: 'bar',
      data: {
        labels: dias,
        datasets: [
          {
            label: 'Ventas Cobradas ($ MXN)',
            data: montosDia,
            backgroundColor: '#6f4e37',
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

  const nombresTop = (resumen.value.top_productos || []).map((p) => p.nombre)
  const ingresosTop = (resumen.value.top_productos || []).map((p) => Number(p.total_ingresos))

  if (canvasTopProductos.value) {
    chartTop = new Chart(canvasTopProductos.value, {
      type: 'doughnut',
      data: {
        labels: nombresTop,
        datasets: [
          {
            data: ingresosTop,
            backgroundColor: ['#3c2415', '#6f4e37', '#a67b5b', '#c89d66', '#d4a359', '#2a7a53', '#8c583a']
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false
      }
    })
  }
}

async function cargarDashboard() {
  cargando.value = true
  try {
    const res = await dashboardService.obtenerResumen()
    if (res.success) {
      resumen.value = res.data
      await nextTick()
      renderizarGraficas()
    }
  } finally {
    cargando.value = false
  }
}

onMounted(() => {
  cargarDashboard()
})

onUnmounted(() => {
  if (chartVentas) chartVentas.destroy()
  if (chartTop) chartTop.destroy()
})
</script>

<template>
  <div>
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">CAMPAÑAS Y BENEFICIOS</span>
        <h3 class="h5 fw-bold mb-1">Administración de Promociones y Descuentos</h3>
        <p class="text-muted small mb-0">
          Configura promociones por porcentaje o monto fijo, define sus fechas de vigencia y selecciona los productos participantes.
        </p>
      </div>
      <button class="btn btn-moka mt-2 mt-md-0" @click="abrirNuevaPromocion">
        <i class="bi bi-plus-circle-fill me-1"></i> Nueva Promoción
      </button>
    </div>

    <!-- Formulario Reactivo de Promoción con Selector Múltiple de Productos -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-if="mostrarFormulario">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          {{ editandoId ? 'Editar Promoción #' + editandoId : 'Crear Nueva Promoción' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormulario = false"></button>
      </div>

      <form @submit.prevent="guardarPromocion" novalidate>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Nombre de la Campaña *</label>
            <input
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.nombre }"
              v-model.trim="form.nombre"
              placeholder="Ej. Viernes de Espresso 20%"
              required
            />
            <div class="invalid-feedback" v-if="errores.nombre">{{ errores.nombre }}</div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Tipo de Descuento *</label>
            <select class="form-select" v-model="form.tipo_descuento">
              <option value="porcentaje">Porcentaje (1% a 100%)</option>
              <option value="monto_fijo">Monto Fijo ($ MXN)</option>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">
              Valor ({{ form.tipo_descuento === 'porcentaje' ? '% de 1 a 100' : '$ MXN' }}) *
            </label>
            <input
              type="text"
              inputmode="decimal"
              class="form-control"
              :class="{ 'is-invalid': errores.valor }"
              v-model="form.valor"
              @keydown="permitirSoloDecimalesKeydown($event, errores, 'valor')"
              @input="form.valor = limpiarSoloDecimales(form.valor, errores, 'valor')"
              required
            />
            <div class="invalid-feedback d-block" v-if="errores.valor">{{ errores.valor }}</div>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-semibold">Descripción *</label>
            <input
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.descripcion }"
              v-model.trim="form.descripcion"
              placeholder="Condiciones y beneficios de la promoción..."
              required
            />
            <div class="invalid-feedback" v-if="errores.descripcion">{{ errores.descripcion }}</div>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold">Fecha de Inicio *</label>
            <input
              type="date"
              class="form-control"
              :class="{ 'is-invalid': errores.fecha_inicio }"
              v-model="form.fecha_inicio"
              required
            />
            <div class="invalid-feedback" v-if="errores.fecha_inicio">{{ errores.fecha_inicio }}</div>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold">Fecha de Fin *</label>
            <input
              type="date"
              class="form-control"
              :class="{ 'is-invalid': errores.fecha_fin }"
              v-model="form.fecha_fin"
              required
            />
            <div class="invalid-feedback" v-if="errores.fecha_fin">{{ errores.fecha_fin }}</div>
          </div>

          <!-- Selector múltiple de productos -->
          <div class="col-12">
            <label class="form-label small fw-semibold">
              Productos Participantes en la Promoción *
            </label>
            <div class="row g-2 p-3 rounded-3 bg-light border">
              <div
                class="col-sm-6 col-md-4 col-lg-3"
                v-for="p in productosActivos"
                :key="p.id_producto"
              >
                <label class="form-check d-flex align-items-center gap-2 p-2 rounded bg-white border mb-0" style="cursor: pointer;">
                  <input
                    class="form-check-input mt-0"
                    type="checkbox"
                    :value="Number(p.id_producto)"
                    v-model="form.productos"
                  />
                  <span class="small">
                    <strong>{{ p.nombre }}</strong>
                    <span class="text-muted d-block">${{ Number(p.precio).toFixed(2) }} MXN</span>
                  </span>
                </label>
              </div>
            </div>
            <div class="text-danger small mt-1" v-if="errores.productos">{{ errores.productos }}</div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <button type="button" class="btn btn-outline-secondary" @click="mostrarFormulario = false">Cancelar</button>
          <button type="submit" class="btn btn-moka" :disabled="guardando">
            <i class="bi bi-save-fill me-1"></i>{{ editandoId ? 'Actualizar Promoción' : 'Crear Promoción' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Tabla de Promociones Vigentes y Vencidas -->
    <div class="card-moka p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          Promociones Registradas ({{ promocionesFiltradas.length }})
        </h4>
        <div class="input-group input-group-sm" style="max-width: 280px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar promoción o producto..."
            v-model="busqueda"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Promoción / Descripción</th>
              <th>Descuento</th>
              <th>Vigencia</th>
              <th>Productos Asociados</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="promocionesPaginadas.length === 0">
              <td colspan="7" class="text-center text-muted py-4">
                No se encontraron promociones que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="pr in promocionesPaginadas" :key="pr.id_promocion">
              <td class="fw-bold text-moka-brown">#{{ pr.id_promocion }}</td>
              <td>
                <div class="fw-bold">{{ pr.nombre }}</div>
                <div class="text-muted small">{{ pr.descripcion }}</div>
              </td>
              <td>
                <span class="badge bg-warning text-dark fs-6">
                  {{ pr.tipo_descuento === 'porcentaje' ? pr.valor + '% OFF' : '-$' + Number(pr.valor).toFixed(2) + ' MXN' }}
                </span>
              </td>
              <td class="small">
                <div><strong>Del:</strong> {{ pr.fecha_inicio }}</div>
                <div><strong>Al:</strong> {{ pr.fecha_fin }}</div>
              </td>
              <td>
                <span
                  v-for="prod in pr.productos"
                  :key="prod.producto_id"
                  class="badge badge-moka me-1 mb-1"
                >
                  {{ prod.producto_nombre }}
                </span>
              </td>
              <td class="text-center">
                <span v-if="pr.vigente" class="badge bg-success">Vigente</span>
                <span v-else-if="pr.estado === 'inactiva'" class="badge bg-danger">Inactiva</span>
                <span v-else class="badge bg-secondary">Fuera de fecha</span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button class="btn btn-outline-primary" @click="abrirEdicion(pr)">
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                  <button
                    class="btn"
                    :class="pr.estado === 'activa' ? 'btn-outline-danger' : 'btn-outline-success'"
                    @click="alternarEstado(pr)"
                  >
                    <i :class="['bi', pr.estado === 'activa' ? 'bi-toggle-on' : 'bi-toggle-off']"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="promocionesFiltradas.length"
        v-model:current-page="paginaActual"
        v-model:page-size="tamanoPagina"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { promocionesService, productosService } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import { permitirSoloDecimalesKeydown, limpiarSoloDecimales } from '../utils/validaciones'

const promociones = ref([])
const productosActivos = ref([])
const busqueda = ref('')
const paginaActual = ref(1)
const tamanoPagina = ref(10)
const mostrarFormulario = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const errores = reactive({})

const promocionesFiltradas = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return promociones.value
  return promociones.value.filter((pr) => {
    const productosTexto = (pr.productos || []).map((p) => p.producto_nombre || '').join(' ').toLowerCase()
    return (
      (pr.nombre && pr.nombre.toLowerCase().includes(q)) ||
      (pr.descripcion && pr.descripcion.toLowerCase().includes(q)) ||
      (pr.estado && pr.estado.toLowerCase().includes(q)) ||
      productosTexto.includes(q)
    )
  })
})

const promocionesPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * tamanoPagina.value
  return promocionesFiltradas.value.slice(inicio, inicio + tamanoPagina.value)
})

watch(busqueda, () => {
  paginaActual.value = 1
})

const hoy = new Date().toISOString().slice(0, 10)
const finMes = new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10)

const form = reactive({
  nombre: '',
  descripcion: '',
  tipo_descuento: 'porcentaje',
  valor: 15,
  fecha_inicio: hoy,
  fecha_fin: finMes,
  productos: []
})

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

async function cargarDatos() {
  const [resPromos, resProds] = await Promise.all([
    promocionesService.listar(),
    productosService.listar({ activos: 1 })
  ])
  if (resPromos.success) promociones.value = resPromos.data || []
  if (resProds.success) productosActivos.value = resProds.data || []
}

function abrirNuevaPromocion() {
  limpiarErrores()
  editandoId.value = null
  form.nombre = ''
  form.descripcion = ''
  form.tipo_descuento = 'porcentaje'
  form.valor = 15
  form.fecha_inicio = hoy
  form.fecha_fin = finMes
  form.productos = []
  mostrarFormulario.value = true
}

function abrirEdicion(pr) {
  limpiarErrores()
  editandoId.value = Number(pr.id_promocion)
  form.nombre = pr.nombre
  form.descripcion = pr.descripcion
  form.tipo_descuento = pr.tipo_descuento
  form.valor = Number(pr.valor)
  form.fecha_inicio = pr.fecha_inicio
  form.fecha_fin = pr.fecha_fin
  form.productos = [...(pr.productos_ids || [])]
  mostrarFormulario.value = true
}

async function guardarPromocion() {
  limpiarErrores()

  if (!form.nombre || form.nombre.length < 3) {
    errores.nombre = 'El nombre es obligatorio.'
  }
  if (!form.descripcion || form.descripcion.length < 5) {
    errores.descripcion = 'La descripción es obligatoria.'
  }
  if (form.tipo_descuento === 'porcentaje' && (form.valor < 1 || form.valor > 100)) {
    errores.valor = 'El porcentaje debe estar entre 1 y 100.'
  } else if (form.tipo_descuento === 'monto_fijo' && form.valor <= 0) {
    errores.valor = 'El monto fijo debe ser mayor a $0.00.'
  }
  if (form.fecha_fin < form.fecha_inicio) {
    errores.fecha_fin = 'La fecha fin no puede ser anterior a la fecha inicio.'
  }
  if (!form.productos || form.productos.length === 0) {
    errores.productos = 'Selecciona al menos un producto activo.'
  }

  if (Object.keys(errores).length > 0) return

  guardando.value = true
  try {
    const res = editandoId.value
      ? await promocionesService.actualizar(editandoId.value, { ...form })
      : await promocionesService.guardar({ ...form })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Promoción Guardada!',
        text: res.message,
        timer: 1500,
        showConfirmButton: false
      })
      mostrarFormulario.value = false
      await cargarDatos()
    } else {
      if (res.errors) Object.assign(errores, res.errors)
      Swal.fire({
        icon: 'error',
        title: 'Error de validación',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

async function alternarEstado(pr) {
  const nuevo = pr.estado === 'activa' ? 'inactiva' : 'activa'
  const res = await promocionesService.cambiarEstado(pr.id_promocion, nuevo)
  if (res.success) {
    await cargarDatos()
  }
}

onMounted(() => {
  cargarDatos()
})
</script>

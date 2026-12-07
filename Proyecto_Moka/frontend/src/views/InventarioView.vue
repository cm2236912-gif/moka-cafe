<template>
  <div>
    <!-- Encabezado de Inventario -->
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">ALMACÉN E INSUMOS</span>
        <h3 class="h5 fw-bold mb-1">Control de Inventario, Insumos y Movimientos</h3>
        <p class="text-muted small mb-0">
          Registra entradas y salidas de ingredientes, consulta las existencias actuales y monitorea las alertas de reposición.
        </p>
      </div>
      <div class="d-flex gap-2 mt-2 mt-md-0">
        <button class="btn btn-moka-outline" @click="mostrarFormIngrediente = !mostrarFormIngrediente">
          <i class="bi bi-plus-circle me-1"></i> Nuevo Ingrediente
        </button>
        <button class="btn btn-moka" @click="mostrarFormMovimiento = !mostrarFormMovimiento">
          <i class="bi bi-arrow-left-right me-1"></i> Registrar Entrada / Salida
        </button>
      </div>
    </div>

    <!-- Banner de Alertas de Stock Bajo -->
    <div class="alert alert-danger border-danger d-flex align-items-center justify-content-between mb-4" v-if="ingredientesPorReponer.length > 0">
      <div class="d-flex align-items-center gap-3">
        <i class="bi bi-exclamation-triangle-fill fs-3 text-danger"></i>
        <div>
          <div class="fw-bold">
            Alerta de Stock Bajo: {{ ingredientesPorReponer.length }} ingrediente(s) requieren reposición inmediata
          </div>
          <div class="small">
            <span
              v-for="ing in ingredientesPorReponer"
              :key="ing.id_ingrediente"
              class="badge bg-danger text-white me-2"
            >
              {{ ing.nombre }}: {{ ing.stock_actual }} / mín. {{ ing.stock_minimo }} {{ ing.unidad_medida }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Formulario 1: Registrar Movimiento de Inventario -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-if="mostrarFormMovimiento">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          <i class="bi bi-box-arrow-in-down me-2 text-moka-brown"></i>Registrar Movimiento de Inventario
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormMovimiento = false"></button>
      </div>

      <form @submit.prevent="guardarMovimiento" class="row g-3" novalidate>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Ingrediente *</label>
          <select class="form-select" v-model.number="formMov.ingrediente_id" required>
            <option v-for="ing in ingredientes" :key="ing.id_ingrediente" :value="Number(ing.id_ingrediente)">
              {{ ing.nombre }} (Actual: {{ ing.stock_actual }} {{ ing.unidad_medida }})
            </option>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label small fw-semibold">Tipo *</label>
          <select class="form-select" v-model="formMov.tipo_movimiento" required>
            <option value="entrada">Entrada (+)</option>
            <option value="salida">Salida (-)</option>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label small fw-semibold">Cantidad *</label>
          <input
            type="text"
            inputmode="decimal"
            class="form-control"
            :class="{ 'is-invalid': erroresMov.cantidad }"
            v-model="formMov.cantidad"
            @keydown="permitirSoloDecimalesKeydown($event, erroresMov, 'cantidad')"
            @input="formMov.cantidad = limpiarSoloDecimales(formMov.cantidad, erroresMov, 'cantidad')"
            required
          />
          <div class="invalid-feedback d-block" v-if="erroresMov.cantidad">{{ erroresMov.cantidad }}</div>
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-semibold">Motivo del Movimiento *</label>
          <input
            type="text"
            class="form-control"
            :class="{ 'is-invalid': erroresMov.motivo }"
            v-model.trim="formMov.motivo"
            @input="delete erroresMov.motivo"
            placeholder="Ej. Compra a proveedor / Merma"
            required
          />
          <div class="invalid-feedback d-block" v-if="erroresMov.motivo">{{ erroresMov.motivo }}</div>
        </div>

        <div class="col-12 d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-outline-secondary" @click="mostrarFormMovimiento = false">
            Cancelar
          </button>
          <button type="submit" class="btn btn-moka" :disabled="guardando">
            <i class="bi bi-check2-circle me-1"></i>Aplicar Movimiento
          </button>
        </div>
      </form>
    </div>

    <!-- Formulario 2: Nuevo / Editar Ingrediente -->
    <div class="card-moka p-4 mb-4 border-2 border-primary" v-if="mostrarFormIngrediente">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          {{ editandoIngId ? 'Editar Ingrediente #' + editandoIngId : 'Registrar Nuevo Ingrediente en Almacén' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormIngrediente = false"></button>
      </div>

      <form @submit.prevent="guardarIngrediente" class="row g-3" novalidate>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Nombre del Ingrediente *</label>
          <input
            type="text"
            class="form-control"
            :class="{ 'is-invalid': erroresIng.nombre }"
            v-model="formIng.nombre"
            @keydown="permitirSoloLetrasKeydown($event, erroresIng, 'nombre')"
            @input="formIng.nombre = limpiarSoloLetras(formIng.nombre, erroresIng, 'nombre')"
            placeholder="Ej. Canela en polvo"
            required
          />
          <div class="invalid-feedback d-block" v-if="erroresIng.nombre">{{ erroresIng.nombre }}</div>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Unidad de Medida *</label>
          <select class="form-select" v-model="formIng.unidad_medida">
            <option value="gramos">gramos</option>
            <option value="mililitros">mililitros</option>
            <option value="piezas">piezas</option>
            <option value="porciones">porciones</option>
          </select>
        </div>
        <div class="col-md-2" v-if="!editandoIngId">
          <label class="form-label small fw-semibold">Stock Inicial *</label>
          <input
            type="text"
            inputmode="decimal"
            class="form-control"
            :class="{ 'is-invalid': erroresIng.stock_actual }"
            v-model="formIng.stock_actual"
            @keydown="permitirSoloDecimalesKeydown($event, erroresIng, 'stock_actual')"
            @input="formIng.stock_actual = limpiarSoloDecimales(formIng.stock_actual, erroresIng, 'stock_actual')"
            required
          />
          <div class="invalid-feedback d-block" v-if="erroresIng.stock_actual">{{ erroresIng.stock_actual }}</div>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Stock Mínimo *</label>
          <input
            type="text"
            inputmode="decimal"
            class="form-control"
            :class="{ 'is-invalid': erroresIng.stock_minimo }"
            v-model="formIng.stock_minimo"
            @keydown="permitirSoloDecimalesKeydown($event, erroresIng, 'stock_minimo')"
            @input="formIng.stock_minimo = limpiarSoloDecimales(formIng.stock_minimo, erroresIng, 'stock_minimo')"
            required
          />
          <div class="invalid-feedback d-block" v-if="erroresIng.stock_minimo">{{ erroresIng.stock_minimo }}</div>
        </div>
        <div class="col-12 d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-outline-secondary" @click="mostrarFormIngrediente = false">Cancelar</button>
          <button type="submit" class="btn btn-moka" :disabled="guardando">
            {{ editandoIngId ? 'Actualizar Ingrediente' : 'Guardar Ingrediente' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Pestañas: Existencias de Ingredientes vs Historial de Movimientos -->
    <div class="card-moka p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="btn-group">
          <button
            type="button"
            class="btn btn-sm"
            :class="pestana === 'existencias' ? 'btn-moka' : 'btn-outline-secondary'"
            @click="pestana = 'existencias'"
          >
            <i class="bi bi-boxes me-1"></i>Existencias Actuales ({{ ingredientes.length }})
          </button>
          <button
            type="button"
            class="btn btn-sm"
            :class="pestana === 'movimientos' ? 'btn-moka' : 'btn-outline-secondary'"
            @click="pestana = 'movimientos'"
          >
            <i class="bi bi-clock-history me-1"></i>Historial de Movimientos ({{ movimientos.length }})
          </button>
        </div>

        <div class="input-group input-group-sm" style="max-width: 280px;" v-if="pestana === 'existencias'">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar ingrediente o unidad..."
            v-model="busqueda"
          />
        </div>
        <div class="input-group input-group-sm" style="max-width: 300px;" v-else>
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar ingrediente, tipo, motivo..."
            v-model="busquedaMov"
          />
        </div>
      </div>

      <!-- TABLA 1: EXISTENCIAS -->
      <div v-if="pestana === 'existencias'">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Ingrediente</th>
                <th>Unidad</th>
                <th class="text-end">Stock Actual</th>
                <th class="text-end">Stock Mínimo</th>
                <th class="text-center">Estado de Stock</th>
                <th class="text-end">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="ingredientesPaginados.length === 0">
                <td colspan="7" class="text-center text-muted py-4">
                  No se encontraron ingredientes que coincidan con la búsqueda.
                </td>
              </tr>
              <tr
                v-for="ing in ingredientesPaginados"
                :key="ing.id_ingrediente"
                :class="{ 'table-warning': ing.por_reponer }"
              >
              <td class="fw-bold text-moka-brown">#{{ ing.id_ingrediente }}</td>
              <td class="fw-semibold">{{ ing.nombre }}</td>
              <td><span class="badge badge-moka">{{ ing.unidad_medida }}</span></td>
              <td class="text-end fw-bold" :class="ing.por_reponer ? 'text-danger' : 'text-success'">
                {{ Number(ing.stock_actual).toFixed(2) }}
              </td>
              <td class="text-end text-muted">{{ Number(ing.stock_minimo).toFixed(2) }}</td>
              <td class="text-center">
                <span v-if="ing.por_reponer" class="badge bg-danger">
                  <i class="bi bi-exclamation-circle-fill me-1"></i>Por Reponer
                </span>
                <span v-else class="badge bg-success-subtle text-success">
                  Suficiente
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button
                    class="btn btn-outline-success"
                    title="Registrar entrada rápida"
                    @click="prepararMovimientoRapido(ing, 'entrada')"
                  >
                    <i class="bi bi-plus-lg"></i> Entrada
                  </button>
                  <button
                    class="btn btn-outline-danger"
                    title="Registrar salida rápida"
                    @click="prepararMovimientoRapido(ing, 'salida')"
                  >
                    <i class="bi bi-dash-lg"></i> Salida
                  </button>
                  <button
                    class="btn btn-outline-primary"
                    title="Editar ingrediente"
                    @click="abrirEdicionIngrediente(ing)"
                  >
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                </div>
              </td>
            </tr>
            </tbody>
          </table>
        </div>

        <TablePagination
          :total-items="ingredientesFiltrados.length"
          v-model:current-page="paginaIng"
          v-model:page-size="tamanoIng"
        />
      </div>

      <!-- TABLA 2: HISTORIAL DE MOVIMIENTOS -->
      <div v-else>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Fecha y Hora</th>
                <th>Ingrediente</th>
                <th class="text-center">Tipo</th>
                <th class="text-end">Cantidad</th>
                <th>Motivo</th>
                <th>Usuario Responsable</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="movimientosPaginados.length === 0">
                <td colspan="7" class="text-center text-muted py-4">
                  No se encontraron movimientos que coincidan con la búsqueda.
                </td>
              </tr>
              <tr v-for="m in movimientosPaginados" :key="m.id_movimiento">
                <td class="fw-bold text-moka-brown">#{{ m.id_movimiento }}</td>
                <td class="small">{{ m.fecha }}</td>
                <td class="fw-semibold">{{ m.ingrediente_nombre }}</td>
                <td class="text-center">
                  <span
                    class="badge text-uppercase"
                    :class="m.tipo_movimiento === 'entrada' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                  >
                    {{ m.tipo_movimiento }}
                  </span>
                </td>
                <td class="text-end fw-bold">
                  {{ m.tipo_movimiento === 'entrada' ? '+' : '-' }}{{ Number(m.cantidad).toFixed(2) }} {{ m.unidad_medida }}
                </td>
                <td class="small">{{ m.motivo }}</td>
                <td><span class="badge badge-moka">{{ m.usuario_nombre }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>

        <TablePagination
          :total-items="movimientosFiltrados.length"
          v-model:current-page="paginaMov"
          v-model:page-size="tamanoMov"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { inventarioService } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import {
  permitirSoloLetrasKeydown,
  limpiarSoloLetras,
  permitirSoloDecimalesKeydown,
  limpiarSoloDecimales
} from '../utils/validaciones'

const ingredientes = ref([])
const movimientos = ref([])
const pestana = ref('existencias')
const busqueda = ref('')
const busquedaMov = ref('')
const paginaIng = ref(1)
const tamanoIng = ref(10)
const paginaMov = ref(1)
const tamanoMov = ref(10)
const mostrarFormMovimiento = ref(true)
const mostrarFormIngrediente = ref(false)
const editandoIngId = ref(null)
const guardando = ref(false)
const erroresMov = reactive({})
const erroresIng = reactive({})

const formMov = reactive({
  ingrediente_id: 3,
  tipo_movimiento: 'entrada',
  cantidad: 500,
  motivo: 'Reposición de insumo en barra'
})

const formIng = reactive({
  nombre: '',
  unidad_medida: 'gramos',
  stock_actual: 1000,
  stock_minimo: 250
})

const ingredientesPorReponer = computed(() => {
  return ingredientes.value.filter((i) => i.por_reponer)
})

const ingredientesFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return ingredientes.value
  return ingredientes.value.filter(
    (i) =>
      i.nombre.toLowerCase().includes(q) ||
      (i.unidad_medida && i.unidad_medida.toLowerCase().includes(q))
  )
})

const ingredientesPaginados = computed(() => {
  const inicio = (paginaIng.value - 1) * tamanoIng.value
  return ingredientesFiltrados.value.slice(inicio, inicio + tamanoIng.value)
})

const movimientosFiltrados = computed(() => {
  const q = busquedaMov.value.trim().toLowerCase()
  if (!q) return movimientos.value
  return movimientos.value.filter(
    (m) =>
      (m.ingrediente_nombre && m.ingrediente_nombre.toLowerCase().includes(q)) ||
      (m.tipo_movimiento && m.tipo_movimiento.toLowerCase().includes(q)) ||
      (m.motivo && m.motivo.toLowerCase().includes(q)) ||
      (m.usuario_nombre && m.usuario_nombre.toLowerCase().includes(q)) ||
      (m.fecha && m.fecha.toLowerCase().includes(q))
  )
})

const movimientosPaginados = computed(() => {
  const inicio = (paginaMov.value - 1) * tamanoMov.value
  return movimientosFiltrados.value.slice(inicio, inicio + tamanoMov.value)
})

watch(busqueda, () => {
  paginaIng.value = 1
})

watch(busquedaMov, () => {
  paginaMov.value = 1
})

async function cargarInventario() {
  const [resIng, resMov] = await Promise.all([
    inventarioService.listarIngredientes(),
    inventarioService.listarMovimientos()
  ])
  if (resIng.success) ingredientes.value = resIng.data || []
  if (resMov.success) movimientos.value = resMov.data || []
}

function prepararMovimientoRapido(ing, tipo) {
  formMov.ingrediente_id = Number(ing.id_ingrediente)
  formMov.tipo_movimiento = tipo
  formMov.cantidad = tipo === 'entrada' ? Number(ing.stock_minimo) : 50
  formMov.motivo = tipo === 'entrada' ? `Reposición de ${ing.nombre}` : `Consumo en barra de ${ing.nombre}`
  mostrarFormMovimiento.value = true
}

function abrirEdicionIngrediente(ing) {
  editandoIngId.value = Number(ing.id_ingrediente)
  formIng.nombre = ing.nombre
  formIng.unidad_medida = ing.unidad_medida
  formIng.stock_minimo = Number(ing.stock_minimo)
  mostrarFormIngrediente.value = true
}

async function guardarMovimiento() {
  guardando.value = true
  try {
    const res = await inventarioService.registrarMovimiento({ ...formMov })
    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Inventario Actualizado!',
        text: `${res.message} Nuevo stock: ${res.data.stock_actual}`,
        timer: 1700,
        showConfirmButton: false
      })
      await cargarInventario()
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Movimiento Rechazado',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

async function guardarIngrediente() {
  guardando.value = true
  try {
    const res = editandoIngId.value
      ? await inventarioService.actualizarIngrediente(editandoIngId.value, { ...formIng })
      : await inventarioService.guardarIngrediente({ ...formIng })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Guardado!',
        text: res.message,
        timer: 1400,
        showConfirmButton: false
      })
      mostrarFormIngrediente.value = false
      editandoIngId.value = null
      await cargarInventario()
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Verifica los datos',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

onMounted(() => {
  cargarInventario()
})
</script>

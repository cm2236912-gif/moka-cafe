<template>
  <div>
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">CATÁLOGO</span>
        <h3 class="h5 fw-bold mb-1">Administración de Categorías de Productos</h3>
        <p class="text-muted small mb-0">
          Clasifica y organiza los productos del menú (bebidas calientes, frías, repostería y alimentos).
        </p>
      </div>
      <button class="btn btn-moka mt-2 mt-md-0" @click="abrirNueva">
        <i class="bi bi-plus-circle-fill me-1"></i> Nueva Categoría
      </button>
    </div>

    <!-- Formulario Reactivo de Categoría -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-if="mostrarFormulario">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          {{ editandoId ? 'Editar Categoría #' + editandoId : 'Registrar Nueva Categoría' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormulario = false"></button>
      </div>

      <form @submit.prevent="guardarCategoria" class="row g-3" novalidate>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Nombre de la Categoría *</label>
          <input
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errores.nombre }"
            v-model="form.nombre"
            @keydown="permitirSoloLetrasKeydown($event, errores, 'nombre')"
            @input="form.nombre = limpiarSoloLetras(form.nombre, errores, 'nombre')"
            placeholder="Ej. Especialidades de Temporada"
            required
          />
          <div class="invalid-feedback d-block" v-if="errores.nombre">{{ errores.nombre }}</div>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Descripción *</label>
          <input
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errores.descripcion }"
            v-model.trim="form.descripcion"
            @input="delete errores.descripcion"
            placeholder="Descripción breve de los productos que agrupa..."
            required
          />
          <div class="invalid-feedback d-block" v-if="errores.descripcion">{{ errores.descripcion }}</div>
        </div>
        <div class="col-md-2 d-flex align-items-start pt-4 gap-2">
          <button type="submit" class="btn btn-moka w-100" :disabled="guardando">
            {{ editandoId ? 'Actualizar' : 'Guardar' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Tabla de Categorías -->
    <div class="card-moka p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          Categorías Registradas ({{ categoriasFiltradas.length }})
        </h4>
        <div class="input-group input-group-sm" style="max-width: 280px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar categoría o descripción..."
            v-model="busqueda"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Nombre</th>
              <th>Descripción</th>
              <th class="text-center">Productos Asociados</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="categoriasPaginadas.length === 0">
              <td colspan="6" class="text-center text-muted py-4">
                No se encontraron categorías que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="cat in categoriasPaginadas" :key="cat.id_categoria">
              <td class="fw-bold text-moka-brown">#{{ cat.id_categoria }}</td>
              <td class="fw-semibold">{{ cat.nombre }}</td>
              <td class="text-muted small">{{ cat.descripcion }}</td>
              <td class="text-center">
                <span class="badge badge-moka">{{ cat.total_productos || 0 }} productos</span>
              </td>
              <td class="text-center">
                <span
                  class="badge"
                  :class="cat.estado === 'activo' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                >
                  {{ cat.estado }}
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button class="btn btn-outline-primary" @click="abrirEdicion(cat)">
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                  <button
                    class="btn"
                    :class="cat.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success'"
                    @click="alternarEstado(cat)"
                  >
                    <i :class="['bi', cat.estado === 'activo' ? 'bi-toggle-on' : 'bi-toggle-off']"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="categoriasFiltradas.length"
        v-model:current-page="paginaActual"
        v-model:page-size="tamanoPagina"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { categoriasService } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import { permitirSoloLetrasKeydown, limpiarSoloLetras, esSoloLetras } from '../utils/validaciones'

const categorias = ref([])
const busqueda = ref('')
const paginaActual = ref(1)
const tamanoPagina = ref(10)
const mostrarFormulario = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const errores = reactive({})

const form = reactive({
  nombre: '',
  descripcion: ''
})

const categoriasFiltradas = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return categorias.value
  return categorias.value.filter(
    (c) =>
      (c.nombre && c.nombre.toLowerCase().includes(q)) ||
      (c.descripcion && c.descripcion.toLowerCase().includes(q)) ||
      (c.estado && c.estado.toLowerCase().includes(q))
  )
})

const categoriasPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * tamanoPagina.value
  return categoriasFiltradas.value.slice(inicio, inicio + tamanoPagina.value)
})

watch(busqueda, () => {
  paginaActual.value = 1
})

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

async function cargarCategorias() {
  const res = await categoriasService.listar()
  if (res.success) {
    categorias.value = res.data || []
  }
}

function abrirNueva() {
  limpiarErrores()
  editandoId.value = null
  form.nombre = ''
  form.descripcion = ''
  mostrarFormulario.value = true
}

function abrirEdicion(cat) {
  limpiarErrores()
  editandoId.value = Number(cat.id_categoria)
  form.nombre = cat.nombre
  form.descripcion = cat.descripcion
  mostrarFormulario.value = true
}

async function guardarCategoria() {
  limpiarErrores()
  if (!form.nombre || form.nombre.trim().length < 3) {
    errores.nombre = 'El nombre de la categoría es obligatorio (mínimo 3 caracteres).'
  } else if (!esSoloLetras(form.nombre)) {
    errores.nombre = 'Solo se permiten letras y espacios (no números ni símbolos).'
  }
  if (!form.descripcion || form.descripcion.trim().length < 5) {
    errores.descripcion = 'La descripción es obligatoria (mínimo 5 caracteres).'
  }
  if (Object.keys(errores).length > 0) return
  guardando.value = true
  try {
    const res = editandoId.value
      ? await categoriasService.actualizar(editandoId.value, { ...form })
      : await categoriasService.guardar({ ...form })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Guardado!',
        text: res.message,
        timer: 1400,
        showConfirmButton: false
      })
      mostrarFormulario.value = false
      await cargarCategorias()
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

async function alternarEstado(cat) {
  const nuevo = cat.estado === 'activo' ? 'inactivo' : 'activo'
  const res = await categoriasService.cambiarEstado(cat.id_categoria, nuevo)
  if (res.success) {
    cat.estado = nuevo
    Swal.fire({
      icon: 'success',
      title: 'Estado Actualizado',
      text: res.message,
      timer: 1300,
      showConfirmButton: false
    })
  }
}

onMounted(() => {
  cargarCategorias()
})
</script>

<template>
  <div>
    <!-- Encabezado de Productos -->
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">CATÁLOGO Y RECETAS</span>
        <h3 class="h5 fw-bold mb-1">Administración de Productos, Imágenes y Recetas</h3>
        <p class="text-muted small mb-0">
          Registra productos con imagen, asigna su categoría, define su precio y configura los insumos que componen su receta.
        </p>
      </div>
      <button class="btn btn-moka mt-2 mt-md-0" @click="abrirNuevoProducto">
        <i class="bi bi-plus-circle-fill me-1"></i> Nuevo Producto
      </button>
    </div>

    <!-- Formulario Reactivo de Producto + Subida de Imagen + Receta de Insumos -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-if="mostrarFormulario">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          <i class="bi bi-cup-hot-fill me-2 text-moka-brown"></i>
          {{ editandoId ? 'Editar Producto #' + editandoId : 'Registrar Nuevo Producto' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormulario = false"></button>
      </div>

      <form @submit.prevent="guardarProducto" novalidate>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Nombre del Producto *</label>
            <input
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.nombre }"
              v-model="form.nombre"
              @keydown="permitirSoloLetrasKeydown($event, errores, 'nombre')"
              @input="form.nombre = limpiarSoloLetras(form.nombre, errores, 'nombre')"
              placeholder="Ej. Cappuccino Avellana"
              required
            />
            <div class="invalid-feedback d-block" v-if="errores.nombre">{{ errores.nombre }}</div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Categoría *</label>
            <select
              class="form-select"
              :class="{ 'is-invalid': errores.categoria_id }"
              v-model.number="form.categoria_id"
              required
            >
              <option value="0" disabled>Selecciona categoría...</option>
              <option v-for="cat in categorias" :key="cat.id_categoria" :value="Number(cat.id_categoria)">
                {{ cat.nombre }}
              </option>
            </select>
            <div class="invalid-feedback" v-if="errores.categoria_id">{{ errores.categoria_id }}</div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Precio ($ MXN) *</label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input
                type="text"
                inputmode="decimal"
                class="form-control"
                :class="{ 'is-invalid': errores.precio }"
                v-model="form.precio"
                @keydown="permitirSoloDecimalesKeydown($event, errores, 'precio')"
                @input="form.precio = limpiarSoloDecimales(form.precio, errores, 'precio')"
                placeholder="55.00"
                required
              />
              <span class="input-group-text">MXN</span>
            </div>
            <div class="invalid-feedback d-block" v-if="errores.precio">{{ errores.precio }}</div>
          </div>

          <div class="col-md-7">
            <label class="form-label small fw-semibold">Descripción del Producto *</label>
            <input
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.descripcion }"
              v-model.trim="form.descripcion"
              placeholder="Describe ingredientes principales, presentación o tamaño (ml/g)..."
              required
            />
            <div class="invalid-feedback" v-if="errores.descripcion">{{ errores.descripcion }}</div>
          </div>

          <div class="col-md-5">
            <label class="form-label small fw-semibold">Imagen del Producto (JPG/PNG/SVG máx. 2 MB)</label>
            <input
              type="file"
              accept=".jpg,.jpeg,.png,.webp,.svg"
              class="form-control"
              :class="{ 'is-invalid': errores.imagen }"
              @change="seleccionarArchivoImagen"
            />
            <div class="invalid-feedback" v-if="errores.imagen">{{ errores.imagen }}</div>
          </div>
        </div>

        <!-- Configuración opcional de receta -->
        <div class="mt-3 p-3 rounded-3 bg-light border" v-if="ingredientesCatalogo.length > 0">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="small fw-bold text-moka-brown">
              <i class="bi bi-list-check me-1"></i>Receta de Insumos por Unidad
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="agregarInsumoReceta">
              <i class="bi bi-plus-lg me-1"></i>Agregar Insumo
            </button>
          </div>

          <div v-if="form.receta.length === 0" class="small text-muted">
            Sin insumos asignados aún. Puedes agregar qué ingredientes consume este producto al prepararse.
          </div>

          <div
            class="row g-2 align-items-center mb-2"
            v-for="(item, idx) in form.receta"
            :key="idx"
          >
            <div class="col-md-6">
              <select class="form-select form-select-sm" v-model.number="item.ingrediente_id">
                <option value="0" disabled>Selecciona ingrediente...</option>
                <option v-for="ing in ingredientesCatalogo" :key="ing.id_ingrediente" :value="Number(ing.id_ingrediente)">
                  {{ ing.nombre }} ({{ ing.unidad_medida }})
                </option>
              </select>
            </div>
            <div class="col-md-4">
              <input
                type="text"
                inputmode="decimal"
                class="form-control form-control-sm"
                :class="{ 'is-invalid': errores['receta_' + idx] }"
                placeholder="Cantidad por unidad"
                v-model="item.cantidad"
                @keydown="permitirSoloDecimalesKeydown($event, errores, 'receta_' + idx)"
                @input="item.cantidad = limpiarSoloDecimales(item.cantidad, errores, 'receta_' + idx)"
              />
              <div class="invalid-feedback d-block" v-if="errores['receta_' + idx]">{{ errores['receta_' + idx] }}</div>
            </div>
            <div class="col-md-2 text-end">
              <button type="button" class="btn btn-sm btn-outline-danger" @click="form.receta.splice(idx, 1)">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <button type="button" class="btn btn-outline-secondary" @click="mostrarFormulario = false">
            Cancelar
          </button>
          <button type="submit" class="btn btn-moka" :disabled="guardando">
            <span v-if="guardando" class="spinner-border spinner-border-sm me-1"></span>
            <i v-else class="bi bi-save-fill me-1"></i>
            {{ editandoId ? 'Guardar Cambios' : 'Registrar Producto' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Filtros y Tabla de Productos -->
    <div class="card-moka p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          Catálogo de Productos ({{ productosFiltrados.length }})
        </h4>
        <div class="d-flex flex-wrap gap-2">
          <select class="form-select form-select-sm" style="width: 210px;" v-model.number="filtroCategoria">
            <option :value="0">Todas las categorías</option>
            <option v-for="cat in categorias" :key="cat.id_categoria" :value="Number(cat.id_categoria)">
              {{ cat.nombre }}
            </option>
          </select>
          <input
            type="text"
            class="form-control form-control-sm"
            style="width: 240px;"
            placeholder="Buscar producto..."
            v-model="busqueda"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Imagen</th>
              <th>Producto / Descripción</th>
              <th>Categoría</th>
              <th class="text-end">Precio</th>
              <th>Receta</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="productosPaginados.length === 0">
              <td colspan="8" class="text-center text-muted py-4">
                No se encontraron productos que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="p in productosPaginados" :key="p.id_producto">
              <td class="fw-bold text-moka-brown">#{{ p.id_producto }}</td>
              <td>
                <img
                  :src="obtenerUrlImagen(p.imagen)"
                  :alt="p.nombre"
                  class="rounded-3 border"
                  style="width: 56px; height: 42px; object-fit: cover;"
                />
              </td>
              <td>
                <div class="fw-bold">{{ p.nombre }}</div>
                <div class="text-muted small">{{ p.descripcion }}</div>
              </td>
              <td>
                <span class="badge badge-moka">{{ p.categoria_nombre }}</span>
              </td>
              <td class="text-end">
                <div class="fw-bold text-moka-brown">${{ Number(p.precio).toFixed(2) }}</div>
                <small v-if="p.descuento_unitario > 0" class="text-success fw-semibold">
                  Promo: ${{ Number(p.precio_promocion).toFixed(2) }}
                </small>
              </td>
              <td>
                <span v-if="p.receta && p.receta.length > 0" class="badge bg-info-subtle text-dark">
                  {{ p.receta.length }} insumo(s)
                </span>
                <span v-else class="small text-muted">Directo</span>
              </td>
              <td class="text-center">
                <span
                  class="badge"
                  :class="p.estado === 'activo' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                >
                  {{ p.estado }}
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button class="btn btn-outline-primary" title="Editar producto" @click="abrirEdicion(p)">
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                  <button
                    class="btn"
                    :class="p.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success'"
                    :title="p.estado === 'activo' ? 'Dar de baja' : 'Reactivar producto'"
                    @click="alternarEstadoProducto(p)"
                  >
                    <i :class="['bi', p.estado === 'activo' ? 'bi-arrow-down-circle' : 'bi-arrow-up-circle']"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="productosFiltrados.length"
        v-model:current-page="paginaActual"
        v-model:page-size="tamanoPagina"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { productosService, categoriasService, getBaseUrl, api } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import {
  permitirSoloLetrasKeydown,
  limpiarSoloLetras,
  permitirSoloDecimalesKeydown,
  limpiarSoloDecimales,
  esSoloLetras
} from '../utils/validaciones'

const productos = ref([])
const categorias = ref([])
const ingredientesCatalogo = ref([])
const filtroCategoria = ref(0)
const busqueda = ref('')
const paginaActual = ref(1)
const tamanoPagina = ref(10)
const mostrarFormulario = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const archivoImagen = ref(null)
const errores = reactive({})

const form = reactive({
  categoria_id: 1,
  nombre: '',
  descripcion: '',
  precio: 45.0,
  receta: []
})

const productosFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return productos.value.filter((p) => {
    const okCat = !filtroCategoria.value || Number(p.categoria_id) === Number(filtroCategoria.value)
    const okTexto =
      !q ||
      p.nombre.toLowerCase().includes(q) ||
      p.descripcion.toLowerCase().includes(q) ||
      (p.categoria_nombre && p.categoria_nombre.toLowerCase().includes(q))
    return okCat && okTexto
  })
})

const productosPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * tamanoPagina.value
  return productosFiltrados.value.slice(inicio, inicio + tamanoPagina.value)
})

watch([busqueda, filtroCategoria], () => {
  paginaActual.value = 1
})

function obtenerUrlImagen(nombreArchivo) {
  const base = getBaseUrl()
  return `${base}/uploads/productos/${nombreArchivo || 'cafe_americano.svg'}`
}

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

function seleccionarArchivoImagen(ev) {
  const file = ev.target.files?.[0] || null
  archivoImagen.value = file
}

function agregarInsumoReceta() {
  const primerIng = ingredientesCatalogo.value[0]?.id_ingrediente || 1
  form.receta.push({
    ingrediente_id: Number(primerIng),
    cantidad: 15
  })
}

async function cargarCatalogos() {
  const [resProd, resCat, resIng] = await Promise.all([
    productosService.listar(),
    categoriasService.listar(),
    api.get('/api/productos/ingredientes')
  ])
  if (resProd.success) productos.value = resProd.data || []
  if (resCat.success) categorias.value = resCat.data || []
  if (resIng.success) ingredientesCatalogo.value = resIng.data || []
}

function abrirNuevoProducto() {
  limpiarErrores()
  editandoId.value = null
  archivoImagen.value = null
  form.categoria_id = Number(categorias.value[0]?.id_categoria || 1)
  form.nombre = ''
  form.descripcion = ''
  form.precio = 45.0
  form.receta = []
  mostrarFormulario.value = true
}

function abrirEdicion(p) {
  limpiarErrores()
  editandoId.value = Number(p.id_producto)
  archivoImagen.value = null
  form.categoria_id = Number(p.categoria_id)
  form.nombre = p.nombre
  form.descripcion = p.descripcion
  form.precio = Number(p.precio)
  form.receta = (p.receta || []).map((r) => ({
    ingrediente_id: Number(r.ingrediente_id),
    cantidad: Number(r.cantidad)
  }))
  mostrarFormulario.value = true
}

async function guardarProducto() {
  limpiarErrores()

  if (!form.nombre || form.nombre.trim().length < 3) {
    errores.nombre = 'El nombre del producto es obligatorio.'
  } else if (!esSoloLetras(form.nombre)) {
    errores.nombre = 'El nombre del producto solo debe contener letras y espacios.'
  }
  if (!form.categoria_id || form.categoria_id <= 0) {
    errores.categoria_id = 'Selecciona una categoría.'
  }
  if (!form.precio || Number(form.precio) <= 0) {
    errores.precio = 'El precio debe ser mayor a $0.00 MXN.'
  }
  if (!form.descripcion || form.descripcion.length < 5) {
    errores.descripcion = 'La descripción es obligatoria.'
  }

  if (Object.keys(errores).length > 0) return

  const fd = new FormData()
  fd.append('categoria_id', String(form.categoria_id))
  fd.append('nombre', form.nombre)
  fd.append('descripcion', form.descripcion)
  fd.append('precio', String(form.precio))
  fd.append('receta', JSON.stringify(form.receta))

  if (archivoImagen.value) {
    fd.append('imagen', archivoImagen.value)
  }

  guardando.value = true
  try {
    const res = editandoId.value
      ? await productosService.actualizar(editandoId.value, fd)
      : await productosService.guardar(fd)

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Producto Guardado!',
        text: res.message,
        timer: 1600,
        showConfirmButton: false
      })
      mostrarFormulario.value = false
      await cargarCatalogos()
    } else {
      if (res.errors) Object.assign(errores, res.errors)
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

async function alternarEstadoProducto(p) {
  const nuevoEstado = p.estado === 'activo' ? 'inactivo' : 'activo'
  const res = await productosService.cambiarEstado(p.id_producto, nuevoEstado)
  if (res.success) {
    p.estado = nuevoEstado
    Swal.fire({
      icon: 'success',
      title: nuevoEstado === 'inactivo' ? 'Producto Dado de Baja' : 'Producto Reactivado',
      text: res.message,
      timer: 1600,
      showConfirmButton: false
    })
  }
}

onMounted(() => {
  cargarCatalogos()
})
</script>

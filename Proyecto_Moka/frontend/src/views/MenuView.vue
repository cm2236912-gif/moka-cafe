<template>
  <div>
    <!-- Encabezado y Pestañas de Categorías del Menú -->
    <div class="card-moka p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
          <span class="badge badge-moka mb-1">CARTA DE ESPECIALIDADES</span>
          <h3 class="h5 fw-bold mb-1">Menú Moka Café, Promociones y Reseñas</h3>
          <p class="text-muted small mb-0">
            Explora nuestras bebidas calientes, frías, repostería y alimentos con sus promociones vigentes y opiniones de clientes.
          </p>
        </div>

        <div class="input-group input-group-sm" style="max-width: 260px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar bebida o postre..."
            v-model="busqueda"
          />
        </div>
      </div>

      <!-- Pestañas de Categorías -->
      <div class="d-flex flex-wrap gap-2">
        <button
          type="button"
          class="btn btn-sm px-3"
          :class="categoriaSeleccionada === '' ? 'btn-moka' : 'btn-moka-outline'"
          @click="cambiarCategoria('')"
        >
          <i class="bi bi-grid-fill me-1"></i>Todo el Menú
        </button>
        <button
          v-for="cat in categorias"
          :key="cat.id_categoria"
          type="button"
          class="btn btn-sm px-3"
          :class="Number(categoriaSeleccionada) === Number(cat.id_categoria) ? 'btn-moka' : 'btn-moka-outline'"
          @click="cambiarCategoria(cat.id_categoria)"
        >
          {{ cat.nombre }}
        </button>
      </div>
    </div>

    <!-- Catálogo de Tarjetas Responsivas de Productos -->
    <div class="row g-4">
      <div
        class="col-sm-6 col-lg-4 col-xl-3"
        v-for="prod in productosFiltrados"
        :key="prod.id_producto"
      >
        <div class="card-moka h-100 d-flex flex-column overflow-hidden">
          <div class="position-relative">
            <img
              :src="obtenerUrlImagen(prod.imagen)"
              :alt="prod.nombre"
              class="w-100"
              style="height: 175px; object-fit: cover;"
            />
            <span class="badge bg-dark bg-opacity-75 text-white position-absolute top-0 start-0 m-2">
              {{ prod.categoria_nombre }}
            </span>
            <span
              v-if="prod.promocion_activa"
              class="badge bg-warning text-dark position-absolute top-0 end-0 m-2 shadow-sm"
            >
              <i class="bi bi-tag-fill me-1"></i>{{ prod.promocion_activa.nombre_promocion }}
            </span>
          </div>

          <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
            <div>
              <h4 class="h6 fw-bold mb-1">{{ prod.nombre }}</h4>
              <p class="text-muted small mb-2">{{ prod.descripcion }}</p>
            </div>

            <div>
              <div class="d-flex align-items-center justify-content-between mb-2">
                <StarRating :modelValue="Number(prod.promedio_calificacion || 0)" :soloLectura="true" />
                <span class="small text-muted">{{ prod.total_resenas }} reseña(s)</span>
              </div>

              <div class="d-flex align-items-center justify-content-between pt-2 border-top gap-2">
                <div>
                  <template v-if="prod.descuento_unitario > 0">
                    <span class="text-decoration-line-through text-muted small me-1">
                      ${{ Number(prod.precio).toFixed(2) }}
                    </span>
                    <span class="h6 fw-bold text-success mb-0 d-block">
                      ${{ Number(prod.precio_promocion).toFixed(2) }} MXN
                    </span>
                  </template>
                  <template v-else>
                    <span class="h6 fw-bold text-moka-brown mb-0">
                      ${{ Number(prod.precio).toFixed(2) }} MXN
                    </span>
                  </template>
                </div>

                <button
                  type="button"
                  class="btn btn-sm btn-moka-outline text-nowrap"
                  @click="abrirResenasProducto(prod)"
                >
                  <i class="bi bi-chat-square-quote-fill me-1"></i>Reseñas
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Centrado de Reseñas y Calificación de 1 a 5 Estrellas -->
    <div
      v-if="productoSeleccionado"
      class="position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center p-3"
      style="background: rgba(20, 12, 8, 0.65); z-index: 1055;"
      @click.self="cerrarModalResenas"
    >
      <div class="card-moka w-100 shadow-lg overflow-hidden" style="max-width: 820px; max-height: 90vh; display: flex; flex-direction: column;">
        <!-- Encabezado del modal -->
        <div class="bg-moka-dark text-white px-4 py-3 d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center gap-3">
            <img
              :src="obtenerUrlImagen(productoSeleccionado.imagen)"
              :alt="productoSeleccionado.nombre"
              class="rounded-3 border border-light"
              style="width: 56px; height: 44px; object-fit: cover;"
            />
            <div>
              <div class="small text-moka-caramel">Opiniones de Clientes</div>
              <h4 class="h5 fw-bold mb-0 text-white">
                {{ productoSeleccionado.nombre }}
                <span class="badge bg-warning text-dark ms-2">
                  {{ Number(productoSeleccionado.promedio_calificacion || 0).toFixed(1) }} ★
                </span>
              </h4>
            </div>
          </div>
          <button type="button" class="btn-close btn-close-white" @click="cerrarModalResenas"></button>
        </div>

        <!-- Cuerpo del modal con scroll propio -->
        <div class="p-4 overflow-auto bg-white">
          <div class="row g-4">
            <!-- Formulario para escribir reseña (Cliente o Administrador) -->
            <div class="col-md-5" v-if="puedeResenar">
              <div class="p-3 rounded-3 bg-moka-beige h-100">
                <h5 class="h6 fw-bold mb-2">
                  <i class="bi bi-pencil-square me-1 text-moka-brown"></i>Califica este producto
                </h5>
                <form @submit.prevent="enviarResena" novalidate>
                  <div class="mb-2">
                    <label class="form-label small fw-semibold d-block mb-1">Tu Calificación (1 a 5 estrellas):</label>
                    <StarRating v-model="formResena.calificacion" :soloLectura="false" />
                  </div>

                  <div class="mb-3">
                    <label class="form-label small fw-semibold">Comentario *</label>
                    <textarea
                      rows="4"
                      maxlength="255"
                      class="form-control"
                      :class="{ 'is-invalid': errorComentario }"
                      v-model.trim="formResena.comentario"
                      @input="errorComentario = ''"
                      placeholder="¿Qué te pareció el sabor, aroma y presentación?"
                      required
                    ></textarea>
                    <div class="invalid-feedback d-block" v-if="errorComentario">{{ errorComentario }}</div>
                  </div>

                  <button type="submit" class="btn btn-moka w-100" :disabled="enviandoResena">
                    <span v-if="enviandoResena" class="spinner-border spinner-border-sm me-1"></span>
                    <i v-else class="bi bi-send-fill me-1"></i>Publicar Reseña
                  </button>
                </form>
              </div>
            </div>

            <!-- Lista de reseñas del producto -->
            <div :class="puedeResenar ? 'col-md-7' : 'col-12'">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="h6 fw-bold mb-0">
                  <i class="bi bi-chat-dots-fill me-1 text-moka-brown"></i>
                  Reseñas registradas ({{ resenasProducto.length }})
                </h5>
              </div>

              <div v-if="cargandoResenas" class="text-center py-4 text-muted small">
                <span class="spinner-border spinner-border-sm me-2"></span>Cargando reseñas...
              </div>

              <div v-else-if="resenasProducto.length === 0" class="text-center p-4 rounded-3 bg-light border text-muted small">
                <i class="bi bi-chat-square-text fs-3 d-block mb-2 text-moka-brown"></i>
                Aún no hay reseñas para <strong>{{ productoSeleccionado.nombre }}</strong>.
                <span v-if="puedeResenar">¡Sé el primero en calificarlo!</span>
              </div>

              <div class="d-flex flex-column gap-2" v-else>
                <div
                  class="p-3 rounded-3 border bg-light"
                  v-for="r in resenasProducto"
                  :key="r.id_resena"
                >
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong class="text-moka-brown">{{ r.cliente_nombre }}</strong>
                    <small class="text-muted">{{ r.fecha }}</small>
                  </div>
                  <StarRating :modelValue="Number(r.calificacion)" :soloLectura="true" />
                  <p class="mb-0 mt-1 small">{{ r.comentario }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Pie del modal -->
        <div class="px-4 py-2 bg-light border-top text-end">
          <button type="button" class="btn btn-sm btn-outline-secondary px-3" @click="cerrarModalResenas">
            Cerrar
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { menuService, resenasService, getBaseUrl } from '../services/api'
import { authStore } from '../stores/auth'
import StarRating from '../components/common/StarRating.vue'

const categorias = ref([])
const productos = ref([])
const categoriaSeleccionada = ref('')
const busqueda = ref('')
const productoSeleccionado = ref(null)
const resenasProducto = ref([])
const cargandoResenas = ref(false)
const enviandoResena = ref(false)
const errorComentario = ref('')

const formResena = reactive({
  calificacion: 5,
  comentario: ''
})

const puedeResenar = computed(() => {
  const rol = authStore.usuario?.rol || ''
  return ['Cliente', 'Administrador'].includes(rol)
})

const productosFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return productos.value
  return productos.value.filter(
    (p) =>
      p.nombre.toLowerCase().includes(q) ||
      p.descripcion.toLowerCase().includes(q)
  )
})

function obtenerUrlImagen(img) {
  return `${getBaseUrl()}/uploads/productos/${img || 'cafe_americano.svg'}`
}

async function cargarMenu(catId = '') {
  const res = await menuService.listar(catId)
  if (res.success && res.data) {
    categorias.value = res.data.categorias || []
    productos.value = res.data.productos || []
  }
}

async function cambiarCategoria(catId) {
  categoriaSeleccionada.value = catId
  await cargarMenu(catId)
}

function cerrarModalResenas() {
  productoSeleccionado.value = null
  resenasProducto.value = []
  errorComentario.value = ''
}

async function abrirResenasProducto(prod) {
  productoSeleccionado.value = prod
  formResena.calificacion = 5
  formResena.comentario = ''
  errorComentario.value = ''
  resenasProducto.value = []
  cargandoResenas.value = true

  try {
    const res = await resenasService.listar(prod.id_producto)
    if (res.success) {
      resenasProducto.value = res.data || []
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error al cargar reseñas',
        text: res.message || 'No se pudieron obtener las reseñas.',
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    cargandoResenas.value = false
  }
}

async function enviarResena() {
  if (!productoSeleccionado.value) return
  if (formResena.comentario.length < 5) {
    errorComentario.value = 'Escribe un comentario de al menos 5 caracteres.'
    return
  }

  enviandoResena.value = true
  try {
    const res = await resenasService.guardar({
      producto_id: productoSeleccionado.value.id_producto,
      calificacion: formResena.calificacion,
      comentario: formResena.comentario
    })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Reseña Registrada!',
        text: res.message,
        timer: 1600,
        showConfirmButton: false
      })
      productoSeleccionado.value.promedio_calificacion = res.data.promedio_producto
      productoSeleccionado.value.total_resenas = Number(productoSeleccionado.value.total_resenas || 0) + 1
      formResena.comentario = ''
      const resLista = await resenasService.listar(productoSeleccionado.value.id_producto)
      if (resLista.success) resenasProducto.value = resLista.data || []
    } else {
      errorComentario.value = res.message
      Swal.fire({
        icon: 'warning',
        title: 'Reseña no permitida',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    enviandoResena.value = false
  }
}

onMounted(() => {
  cargarMenu()
})
</script>

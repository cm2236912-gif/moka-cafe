<template>
  <div>
    <!-- Encabezado y resumen visual de estados de mesas -->
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">SALÓN Y TERRAZA</span>
        <h3 class="h5 fw-bold mb-1">Mapa Visual y Control de Mesas</h3>
        <p class="text-muted small mb-0">
          Administra el estado de las mesas en tiempo real (<strong>disponible</strong>, <strong>ocupada</strong>, <strong>reservada</strong>).
        </p>
      </div>
      <div class="d-flex gap-2 mt-2 mt-md-0" v-if="esAdmin">
        <button class="btn btn-moka" @click="abrirNuevaMesa">
          <i class="bi bi-plus-circle-fill me-1"></i> Nueva Mesa
        </button>
      </div>
    </div>

    <!-- Formulario para Alta / Edición de Capacidad de Mesa -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-if="mostrarFormulario && esAdmin">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          {{ editandoId ? 'Editar Capacidad de Mesa' : 'Registrar Nueva Mesa' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormulario = false"></button>
      </div>

      <form @submit.prevent="guardarMesa" class="row g-3 align-items-start" novalidate>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Número de Mesa *</label>
          <input
            type="text"
            inputmode="numeric"
            maxlength="3"
            class="form-control"
            :class="{ 'is-invalid': errores.numero_mesa }"
            v-model="form.numero_mesa"
            @keydown="permitirSoloEnterosKeydown($event, errores, 'numero_mesa')"
            @input="form.numero_mesa = limpiarSoloEnteros(form.numero_mesa, 3, errores, 'numero_mesa')"
            required
          />
          <div class="invalid-feedback d-block" v-if="errores.numero_mesa">{{ errores.numero_mesa }}</div>
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Capacidad (Personas) *</label>
          <input
            type="text"
            inputmode="numeric"
            maxlength="2"
            class="form-control"
            :class="{ 'is-invalid': errores.capacidad }"
            v-model="form.capacidad"
            @keydown="permitirSoloEnterosKeydown($event, errores, 'capacidad')"
            @input="form.capacidad = limpiarSoloEnteros(form.capacidad, 2, errores, 'capacidad')"
            required
          />
          <div class="invalid-feedback d-block" v-if="errores.capacidad">{{ errores.capacidad }}</div>
        </div>
        <div class="col-md-4 d-flex gap-2 pt-4">
          <button type="submit" class="btn btn-moka flex-grow-1" :disabled="guardando">
            <i class="bi bi-save-fill me-1"></i>{{ editandoId ? 'Actualizar Capacidad' : 'Registrar Mesa' }}
          </button>
          <button type="button" class="btn btn-outline-secondary" @click="mostrarFormulario = false">
            Cancelar
          </button>
        </div>
      </form>
    </div>

    <!-- Barra de contadores y filtros por estado -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div class="d-flex flex-wrap gap-2">
        <button
          type="button"
          class="btn btn-sm"
          :class="filtroEstado === '' ? 'btn-moka' : 'btn-outline-secondary'"
          @click="filtroEstado = ''"
        >
          Todas ({{ mesas.length }})
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="filtroEstado === 'disponible' ? 'btn-success' : 'btn-outline-success'"
          @click="filtroEstado = 'disponible'"
        >
          Disponibles ({{ contarPorEstado('disponible') }})
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="filtroEstado === 'ocupada' ? 'btn-danger' : 'btn-outline-danger'"
          @click="filtroEstado = 'ocupada'"
        >
          Ocupadas ({{ contarPorEstado('ocupada') }})
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="filtroEstado === 'reservada' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'"
          @click="filtroEstado = 'reservada'"
        >
          Reservadas ({{ contarPorEstado('reservada') }})
        </button>
      </div>

      <button class="btn btn-sm btn-moka-outline" @click="cargarMesas">
        <i class="bi bi-arrow-clockwise me-1"></i>Refrescar Mapa
      </button>
    </div>

    <!-- Cuadrícula visual de Mesas -->
    <div class="row g-3">
      <div
        class="col-sm-6 col-md-4 col-lg-3"
        v-for="mesa in mesasFiltradas"
        :key="mesa.id_mesa"
      >
        <div class="h-100 d-flex flex-column">
          <MesaCard
            :mesa="mesa"
            :permitirCambio="true"
            @cambiar-estado="cambiarEstadoMesa"
          />
          <button
            v-if="esAdmin"
            type="button"
            class="btn btn-link btn-sm text-muted text-decoration-none mt-1"
            @click="abrirEdicionMesa(mesa)"
          >
            <i class="bi bi-pencil-square me-1"></i>Editar capacidad (Mesa #{{ mesa.numero_mesa }})
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { mesasService } from '../services/api'
import { authStore } from '../stores/auth'
import MesaCard from '../components/common/MesaCard.vue'
import { permitirSoloEnterosKeydown, limpiarSoloEnteros } from '../utils/validaciones'

const mesas = ref([])
const filtroEstado = ref('')
const mostrarFormulario = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const errores = reactive({})

const esAdmin = computed(() => authStore.usuario?.rol === 'Administrador')

const form = reactive({
  numero_mesa: 9,
  capacidad: 4
})

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

const mesasFiltradas = computed(() => {
  if (!filtroEstado.value) return mesas.value
  return mesas.value.filter((m) => m.estado === filtroEstado.value)
})

function contarPorEstado(estado) {
  return mesas.value.filter((m) => m.estado === estado).length
}

async function cargarMesas() {
  const res = await mesasService.listar()
  if (res.success) {
    mesas.value = res.data || []
  }
}

function abrirNuevaMesa() {
  editandoId.value = null
  const maxNum = mesas.value.reduce((max, m) => Math.max(max, Number(m.numero_mesa)), 0)
  form.numero_mesa = maxNum + 1
  form.capacidad = 4
  mostrarFormulario.value = true
}

function abrirEdicionMesa(mesa) {
  editandoId.value = Number(mesa.id_mesa)
  form.numero_mesa = Number(mesa.numero_mesa)
  form.capacidad = Number(mesa.capacidad)
  mostrarFormulario.value = true
}

async function guardarMesa() {
  limpiarErrores()
  if (!form.numero_mesa || Number(form.numero_mesa) <= 0) {
    errores.numero_mesa = 'Ingresa un número de mesa entero mayor a 0.'
  }
  if (!form.capacidad || Number(form.capacidad) <= 0 || Number(form.capacidad) > 20) {
    errores.capacidad = 'La capacidad debe ser un número entre 1 y 20 personas.'
  }
  if (Object.keys(errores).length > 0) return

  guardando.value = true
  try {
    const res = editandoId.value
      ? await mesasService.actualizar(editandoId.value, { ...form })
      : await mesasService.guardar({ ...form })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Mesa Guardada!',
        text: res.message,
        timer: 1400,
        showConfirmButton: false
      })
      mostrarFormulario.value = false
      await cargarMesas()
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

async function cambiarEstadoMesa({ id_mesa, estado }) {
  const res = await mesasService.cambiarEstado(id_mesa, estado)
  if (res.success) {
    const idx = mesas.value.findIndex((m) => Number(m.id_mesa) === Number(id_mesa))
    if (idx !== -1) {
      mesas.value[idx].estado = estado
    }
    Swal.fire({
      icon: 'success',
      title: 'Estado Actualizado',
      text: res.message,
      timer: 1300,
      showConfirmButton: false
    })
  } else {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: res.message,
      confirmButtonColor: '#6f4e37'
    })
  }
}

onMounted(() => {
  cargarMesas()
})
</script>

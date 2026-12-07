<template>
  <div>
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">DIRECTORIO DE CLIENTES</span>
        <h3 class="h5 fw-bold mb-1">Administración de Clientes e Historial de Consumo</h3>
        <p class="text-muted small mb-0">
          Registra y actualiza los datos de los clientes de la cafetería y consulta su historial de pedidos y reservaciones.
        </p>
      </div>
      <button class="btn btn-moka mt-2 mt-md-0" @click="abrirNuevoCliente">
        <i class="bi bi-person-plus-fill me-1"></i> Nuevo Cliente
      </button>
    </div>

    <!-- Formulario Reactivo de Cliente -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-if="mostrarFormulario">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          {{ editandoId ? 'Editar Cliente #' + editandoId : 'Registrar Nuevo Cliente' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormulario = false"></button>
      </div>

      <form @submit.prevent="guardarCliente" novalidate class="row g-3">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Nombre Completo *</label>
          <input
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errores.nombre }"
            v-model="form.nombre"
            @keydown="permitirSoloLetrasKeydown($event, errores, 'nombre')"
            @input="form.nombre = limpiarSoloLetras(form.nombre, errores, 'nombre')"
            placeholder="Ej. Jorge Alberto Méndez"
            required
          />
          <div class="invalid-feedback d-block" v-if="errores.nombre">{{ errores.nombre }}</div>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Teléfono (10 dígitos) *</label>
          <input
            type="text"
            inputmode="numeric"
            maxlength="10"
            class="form-control"
            :class="{ 'is-invalid': errores.telefono }"
            v-model="form.telefono"
            @keydown="permitirSoloEnterosKeydown($event, errores, 'telefono')"
            @input="form.telefono = limpiarSoloEnteros(form.telefono, 10, errores, 'telefono')"
            placeholder="4831234567"
            required
          />
          <div class="invalid-feedback d-block" v-if="errores.telefono">{{ errores.telefono }}</div>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Correo Electrónico *</label>
          <input
            type="email"
            class="form-control"
            :class="{ 'is-invalid': errores.correo }"
            v-model.trim="form.correo"
            placeholder="cliente@correo.com"
            required
          />
          <div class="invalid-feedback" v-if="errores.correo">{{ errores.correo }}</div>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn btn-moka w-100" :disabled="guardando">
            {{ editandoId ? 'Actualizar' : 'Guardar' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Panel de Historial del Cliente Seleccionado -->
    <div class="card-moka p-4 mb-4 border-2 border-primary" v-if="historialActivo">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <span class="badge bg-primary-subtle text-primary mb-1">HISTORIAL DEL CLIENTE</span>
          <h4 class="h6 fw-bold mb-0">
            {{ historialActivo.cliente.nombre }} — {{ historialActivo.cliente.correo }} ({{ historialActivo.cliente.telefono }})
          </h4>
        </div>
        <button type="button" class="btn-close" @click="historialActivo = null"></button>
      </div>

      <div class="row g-3">
        <div class="col-md-7">
          <h5 class="small fw-bold text-moka-brown">
            <i class="bi bi-receipt me-1"></i>Pedidos Realizados ({{ historialActivo.historial.pedidos.length }})
          </h5>
          <div v-if="historialActivo.historial.pedidos.length === 0" class="small text-muted">
            Este cliente aún no tiene pedidos registrados.
          </div>
          <div class="table-responsive" v-else>
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Folio</th>
                  <th>Fecha</th>
                  <th>Mesa</th>
                  <th>Estado</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="ped in historialActivo.historial.pedidos" :key="ped.id_pedido">
                  <td class="fw-bold">#{{ ped.id_pedido }}</td>
                  <td class="small">{{ ped.fecha_pedido }}</td>
                  <td>Mesa #{{ ped.numero_mesa }}</td>
                  <td><span class="badge badge-moka">{{ ped.nombre_estado }}</span></td>
                  <td class="text-end fw-bold">${{ Number(ped.total).toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="col-md-5">
          <h5 class="small fw-bold text-moka-brown">
            <i class="bi bi-calendar-check me-1"></i>Reservaciones ({{ historialActivo.historial.reservaciones.length }})
          </h5>
          <div v-if="historialActivo.historial.reservaciones.length === 0" class="small text-muted">
            Sin reservaciones registradas.
          </div>
          <div class="table-responsive" v-else>
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Fecha y Hora</th>
                  <th>Mesa</th>
                  <th>Personas</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="res in historialActivo.historial.reservaciones" :key="res.id_reservacion">
                  <td class="small">
                    {{ res.fecha }} {{ (res.hora || '').slice(0, 5) }}{{ res.hora_fin ? ' - ' + res.hora_fin.slice(0, 5) : '' }}
                  </td>
                  <td>Mesa #{{ res.numero_mesa }}</td>
                  <td>{{ res.personas }}</td>
                  <td><span class="badge bg-success-subtle text-success">{{ res.estado }}</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabla de Clientes con Búsqueda Dinámica -->
    <div class="card-moka p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          Clientes Registrados ({{ clientes.length }})
        </h4>
        <div class="input-group input-group-sm" style="max-width: 300px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Buscar por nombre, correo o teléfono..."
            v-model="busqueda"
            @input="cargarClientes"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Nombre del Cliente</th>
              <th>Teléfono</th>
              <th>Correo Electrónico</th>
              <th class="text-center">Pedidos</th>
              <th class="text-end">Consumo Total</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="clientesPaginados.length === 0">
              <td colspan="8" class="text-center text-muted py-4">
                No se encontraron clientes que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="c in clientesPaginados" :key="c.id_cliente">
              <td class="fw-bold text-moka-brown">#{{ c.id_cliente }}</td>
              <td class="fw-semibold">{{ c.nombre }}</td>
              <td>{{ c.telefono }}</td>
              <td>{{ c.correo }}</td>
              <td class="text-center">
                <span class="badge badge-moka">{{ c.total_pedidos }}</span>
              </td>
              <td class="text-end fw-semibold text-moka-brown">
                ${{ Number(c.monto_acumulado || 0).toFixed(2) }}
              </td>
              <td class="text-center">
                <span
                  class="badge"
                  :class="c.estado === 'activo' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                >
                  {{ c.estado }}
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button
                    class="btn btn-outline-dark"
                    title="Consultar historial de pedidos y reservaciones"
                    @click="verHistorial(c)"
                  >
                    <i class="bi bi-clock-history me-1"></i>Historial
                  </button>
                  <button
                    class="btn btn-outline-primary"
                    title="Editar cliente"
                    @click="abrirEdicion(c)"
                  >
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                  <button
                    v-if="Number(c.id_cliente) !== 1"
                    class="btn"
                    :class="c.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success'"
                    :title="c.estado === 'activo' ? 'Desactivar cliente' : 'Reactivar cliente'"
                    @click="alternarEstado(c)"
                  >
                    <i :class="['bi', c.estado === 'activo' ? 'bi-person-slash' : 'bi-person-check-fill']"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="clientes.length"
        v-model:current-page="paginaActual"
        v-model:page-size="tamanoPagina"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { clientesService } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import {
  permitirSoloLetrasKeydown,
  limpiarSoloLetras,
  permitirSoloEnterosKeydown,
  limpiarSoloEnteros,
  esSoloLetras
} from '../utils/validaciones'

const clientes = ref([])
const busqueda = ref('')
const paginaActual = ref(1)
const tamanoPagina = ref(10)
const mostrarFormulario = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const historialActivo = ref(null)
const errores = reactive({})

const clientesPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * tamanoPagina.value
  return clientes.value.slice(inicio, inicio + tamanoPagina.value)
})

const form = reactive({
  nombre: '',
  telefono: '',
  correo: ''
})

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

async function cargarClientes() {
  paginaActual.value = 1
  const res = await clientesService.listar(busqueda.value)
  if (res.success) {
    clientes.value = res.data || []
  }
}

function abrirNuevoCliente() {
  limpiarErrores()
  editandoId.value = null
  form.nombre = ''
  form.telefono = ''
  form.correo = ''
  mostrarFormulario.value = true
}

function abrirEdicion(c) {
  limpiarErrores()
  editandoId.value = Number(c.id_cliente)
  form.nombre = c.nombre
  form.telefono = c.telefono
  form.correo = c.correo
  mostrarFormulario.value = true
}

async function guardarCliente() {
  limpiarErrores()
  if (!form.nombre || form.nombre.trim().length < 3) {
    errores.nombre = 'El nombre es obligatorio (mínimo 3 caracteres).'
  } else if (!esSoloLetras(form.nombre)) {
    errores.nombre = 'El nombre solo puede contener letras y espacios.'
  }
  if (!/^\d{10}$/.test(form.telefono)) {
    errores.telefono = 'Ingresa un teléfono de 10 dígitos.'
  }
  if (!form.correo || !form.correo.includes('@')) {
    errores.correo = 'Ingresa un correo válido.'
  }
  if (Object.keys(errores).length > 0) return

  guardando.value = true
  try {
    const res = editandoId.value
      ? await clientesService.actualizar(editandoId.value, { ...form })
      : await clientesService.guardar({ ...form })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Cliente Guardado!',
        text: res.message,
        timer: 1400,
        showConfirmButton: false
      })
      mostrarFormulario.value = false
      await cargarClientes()
    } else {
      if (res.errors) Object.assign(errores, res.errors)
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

async function verHistorial(c) {
  const res = await clientesService.historial(c.id_cliente)
  if (res.success) {
    historialActivo.value = res.data
  }
}

async function alternarEstado(c) {
  const nuevo = c.estado === 'activo' ? 'inactivo' : 'activo'
  const res = await clientesService.cambiarEstado(c.id_cliente, nuevo)
  if (res.success) {
    c.estado = nuevo
    Swal.fire({
      icon: 'success',
      title: 'Estado Actualizado',
      text: res.message,
      timer: 1400,
      showConfirmButton: false
    })
  }
}

onMounted(() => {
  cargarClientes()
})
</script>

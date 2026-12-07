<template>
  <div>
    <div class="card-moka p-4 mb-4">
      <span class="badge badge-moka mb-1">AGENDA DE MESAS · HORARIO 09:00 A 22:00 HRS</span>
      <h3 class="h5 fw-bold mb-1">Programación y Control de Reservaciones</h3>
      <p class="text-muted small mb-0">
        Moka Café atiende de <strong>09:00 a.m. a 10:00 p.m.</strong> Selecciona fecha, hora de entrada, hora de salida y personas para consultar las mesas libres en ese horario.
      </p>
    </div>

    <div class="row g-4">
      <!-- Columna izquierda: Formulario reactivo de nueva reservación -->
      <div class="col-lg-5">
        <div class="card-moka p-4">
          <h4 class="h6 fw-bold mb-3">
            <i class="bi bi-calendar-plus-fill me-2 text-moka-brown"></i>Registrar Nueva Reservación
          </h4>

          <form @submit.prevent="guardarReservacion" novalidate>
            <div class="mb-3" v-if="!esCliente">
              <label class="form-label small fw-semibold">Cliente *</label>
              <select
                class="form-select"
                :class="{ 'is-invalid': errores.cliente_id }"
                v-model.number="form.cliente_id"
                required
              >
                <option value="0" disabled>Selecciona un cliente...</option>
                <option v-for="c in clientes" :key="c.id_cliente" :value="Number(c.id_cliente)">
                  {{ c.nombre }} ({{ c.telefono }})
                </option>
              </select>
              <div class="invalid-feedback d-block" v-if="errores.cliente_id">{{ errores.cliente_id }}</div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold">Fecha *</label>
              <input
                type="date"
                class="form-control"
                :class="{ 'is-invalid': errores.fecha }"
                v-model="form.fecha"
                @change="validarHorarioYConsultar"
                required
              />
              <div class="invalid-feedback d-block" v-if="errores.fecha">{{ errores.fecha }}</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Hora de Entrada (09:00 - 21:30) *</label>
                <input
                  type="time"
                  min="09:00"
                  max="21:30"
                  class="form-control"
                  :class="{ 'is-invalid': errores.hora }"
                  v-model="form.hora"
                  @change="alCambiarHoraEntrada"
                  required
                />
                <div class="invalid-feedback d-block" v-if="errores.hora">{{ errores.hora }}</div>
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Hora de Salida (hasta 22:00) *</label>
                <input
                  type="time"
                  min="09:30"
                  max="22:00"
                  class="form-control"
                  :class="{ 'is-invalid': errores.hora_fin }"
                  v-model="form.hora_fin"
                  @change="validarHorarioYConsultar"
                  required
                />
                <div class="invalid-feedback d-block" v-if="errores.hora_fin">{{ errores.hora_fin }}</div>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold">Número de Personas *</label>
              <input
                type="text"
                inputmode="numeric"
                maxlength="2"
                class="form-control"
                :class="{ 'is-invalid': errores.personas }"
                v-model="form.personas"
                @keydown="permitirSoloEnterosKeydown($event, errores, 'personas')"
                @input="form.personas = limpiarSoloEnteros(form.personas, 2, errores, 'personas'); validarHorarioYConsultar()"
                required
              />
              <div class="invalid-feedback d-block" v-if="errores.personas">{{ errores.personas }}</div>
            </div>

            <div class="mb-4">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-semibold mb-0">
                  Mesas Disponibles en este Horario *
                </label>
                <button
                  type="button"
                  class="btn btn-link btn-sm p-0 text-moka-brown text-decoration-none"
                  @click="validarHorarioYConsultar"
                >
                  <i class="bi bi-arrow-repeat me-1"></i>Verificar horario
                </button>
              </div>

              <select
                class="form-select"
                :class="{ 'is-invalid': errores.mesa_id }"
                v-model.number="form.mesa_id"
                required
              >
                <option value="0" disabled>
                  {{ mesasDisponibles.length > 0 ? 'Selecciona una mesa libre...' : 'No hay mesas libres en este horario' }}
                </option>
                <option v-for="m in mesasDisponibles" :key="m.id_mesa" :value="Number(m.id_mesa)">
                  Mesa #{{ m.numero_mesa }} — Capacidad: {{ m.capacidad }} personas
                </option>
              </select>
              <div class="invalid-feedback d-block" v-if="errores.mesa_id">{{ errores.mesa_id }}</div>
              <div class="form-text small">
                Horario de atención: <strong>09:00 a 22:00 hrs</strong>. Si una mesa ya está reservada en este horario, solo aparecerá disponible en otros horarios libres.
              </div>
            </div>

            <button type="submit" class="btn btn-moka w-100 py-2" :disabled="guardando">
              <span v-if="guardando" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-calendar2-check-fill me-1"></i>
              Confirmar Reservación
            </button>
          </form>
        </div>
      </div>

      <!-- Columna derecha: Tabla de reservaciones con Buscador y Paginación -->
      <div class="col-lg-7">
        <div class="card-moka p-4 h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h4 class="h6 fw-bold mb-0">
              Reservaciones Programadas ({{ reservacionesFiltradas.length }})
            </h4>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <div class="input-group input-group-sm" style="width: 210px;">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input
                  type="text"
                  class="form-control"
                  placeholder="Buscar cliente, mesa..."
                  v-model="busqueda"
                  @input="paginaActual = 1"
                />
              </div>
              <input
                type="date"
                class="form-control form-control-sm"
                style="width: 150px;"
                v-model="filtroFecha"
                @change="cargarReservaciones"
              />
              <button
                v-if="filtroFecha"
                type="button"
                class="btn btn-sm btn-outline-secondary"
                @click="limpiarFiltroFecha"
              >
                Todas
              </button>
            </div>
          </div>

          <div v-if="reservacionesFiltradas.length === 0" class="text-center text-muted py-5 small">
            No hay reservaciones registradas para el filtro seleccionado.
          </div>

          <div v-else>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Folio</th>
                    <th>Cliente</th>
                    <th>Mesa</th>
                    <th>Fecha y Horario</th>
                    <th class="text-center">Pers.</th>
                    <th class="text-center">Estado</th>
                    <th class="text-end">Acción</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="r in reservacionesPaginadas" :key="r.id_reservacion">
                    <td class="fw-bold text-moka-brown">#{{ r.id_reservacion }}</td>
                    <td>
                      <div class="fw-semibold">{{ r.cliente_nombre }}</div>
                      <small class="text-muted">{{ r.cliente_telefono }}</small>
                    </td>
                    <td>
                      <span class="badge badge-moka">Mesa #{{ r.numero_mesa }}</span>
                    </td>
                    <td>
                      <div class="fw-semibold">{{ r.fecha }}</div>
                      <small class="text-muted">
                        <i class="bi bi-clock me-1"></i>{{ String(r.hora).slice(0, 5) }} - {{ String(r.hora_fin || '').slice(0, 5) }} hrs
                      </small>
                    </td>
                    <td class="text-center fw-bold">{{ r.personas }}</td>
                    <td class="text-center">
                      <span
                        class="badge"
                        :class="r.estado === 'confirmada' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'"
                      >
                        {{ r.estado }}
                      </span>
                    </td>
                    <td class="text-end">
                      <button
                        v-if="r.estado === 'confirmada'"
                        class="btn btn-sm btn-outline-danger"
                        title="Cancelar reservación"
                        @click="cancelarReservacion(r)"
                      >
                        <i class="bi bi-x-circle"></i> Cancelar
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <TablePagination
              :total-items="reservacionesFiltradas.length"
              v-model:current-page="paginaActual"
              v-model:page-size="tamanoPagina"
            />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { reservacionesService, clientesService } from '../services/api'
import { authStore } from '../stores/auth'
import { permitirSoloEnterosKeydown, limpiarSoloEnteros } from '../utils/validaciones'
import TablePagination from '../components/common/TablePagination.vue'

const reservaciones = ref([])
const clientes = ref([])
const mesasDisponibles = ref([])
const filtroFecha = ref('')
const busqueda = ref('')
const paginaActual = ref(1)
const tamanoPagina = ref(5)
const guardando = ref(false)
const errores = reactive({})

const esCliente = computed(() => authStore.usuario?.rol === 'Cliente')
const manana = new Date(Date.now() + 86400000).toISOString().slice(0, 10)

const form = reactive({
  cliente_id: authStore.usuario?.cliente_id || 2,
  mesa_id: 0,
  fecha: manana,
  hora: '17:00',
  hora_fin: '19:00',
  personas: '2'
})

const reservacionesFiltradas = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return reservaciones.value
  return reservaciones.value.filter(
    (r) =>
      String(r.id_reservacion).includes(q) ||
      (r.cliente_nombre && r.cliente_nombre.toLowerCase().includes(q)) ||
      String(r.numero_mesa).includes(q) ||
      (r.fecha && r.fecha.includes(q)) ||
      (r.estado && r.estado.toLowerCase().includes(q))
  )
})

const reservacionesPaginadas = computed(() => {
  const inicio = (paginaActual.value - 1) * tamanoPagina.value
  return reservacionesFiltradas.value.slice(inicio, inicio + tamanoPagina.value)
})

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

function calcularHoraSalidaPorDefecto(horaEntrada) {
  if (!horaEntrada || !horaEntrada.includes(':')) return '19:00'
  const [h, m] = horaEntrada.split(':').map(Number)
  let totalMin = h * 60 + m + 120 // +2 horas por defecto
  const maxMin = 22 * 60 // Cierre a las 22:00
  if (totalMin > maxMin) totalMin = maxMin
  const hh = String(Math.floor(totalMin / 60)).padStart(2, '0')
  const mm = String(totalMin % 60).padStart(2, '0')
  return `${hh}:${mm}`
}

function alCambiarHoraEntrada() {
  form.hora_fin = calcularHoraSalidaPorDefecto(form.hora)
  validarHorarioYConsultar()
}

function validarRangoHorario() {
  delete errores.hora
  delete errores.hora_fin
  delete errores.fecha

  if (!form.hora || form.hora < '09:00' || form.hora >= '22:00') {
    errores.hora = 'Moka Café abre de 09:00 a 22:00 hrs. Selecciona una hora de entrada válida.'
    return false
  }
  if (!form.hora_fin || form.hora_fin > '22:00') {
    errores.hora_fin = 'La hora de salida no puede pasar de las 22:00 hrs (cierre).'
    return false
  }
  if (form.hora_fin <= form.hora) {
    errores.hora_fin = 'La hora de salida debe ser mayor que la hora de entrada.'
    return false
  }
  const [h1, m1] = form.hora.split(':').map(Number)
  const [h2, m2] = form.hora_fin.split(':').map(Number)
  const diff = (h2 * 60 + m2) - (h1 * 60 + m1)
  if (diff < 30) {
    errores.hora_fin = 'La reservación debe durar al menos 30 minutos.'
    return false
  }
  if (diff > 180) {
    errores.hora_fin = 'La duración máxima permitida por reservación es de 3 horas.'
    return false
  }
  return true
}

async function validarHorarioYConsultar() {
  if (!validarRangoHorario()) {
    mesasDisponibles.value = []
    form.mesa_id = 0
    return
  }
  await consultarMesasLibres()
}

async function cargarReservaciones() {
  const res = await reservacionesService.listar(filtroFecha.value)
  if (res.success) {
    reservaciones.value = res.data || []
    paginaActual.value = 1
  }
}

function limpiarFiltroFecha() {
  filtroFecha.value = ''
  cargarReservaciones()
}

async function consultarMesasLibres() {
  if (!form.fecha || !form.hora || !form.hora_fin || Number(form.personas) <= 0) return
  const res = await reservacionesService.disponibilidad(form.fecha, form.hora, form.hora_fin, Number(form.personas))
  if (res.success) {
    mesasDisponibles.value = res.data || []
    delete errores.mesa_id
    if (mesasDisponibles.value.length > 0) {
      const sigueDisponible = mesasDisponibles.value.some((m) => Number(m.id_mesa) === Number(form.mesa_id))
      if (!sigueDisponible) {
        form.mesa_id = Number(mesasDisponibles.value[0].id_mesa)
      }
    } else {
      form.mesa_id = 0
      errores.mesa_id = 'No hay mesas disponibles en ese horario. Prueba otro horario libre.'
    }
  } else {
    mesasDisponibles.value = []
    form.mesa_id = 0
    if (res.errors) Object.assign(errores, res.errors)
  }
}

async function guardarReservacion() {
  limpiarErrores()

  if (!esCliente.value && (!form.cliente_id || form.cliente_id <= 0)) {
    errores.cliente_id = 'Selecciona un cliente.'
  }
  if (!form.fecha) {
    errores.fecha = 'Selecciona una fecha futura.'
  }
  validarRangoHorario()
  if (!form.personas || Number(form.personas) <= 0) {
    errores.personas = 'Ingresa el número de personas.'
  }
  if (!form.mesa_id || form.mesa_id <= 0) {
    errores.mesa_id = 'Selecciona una mesa disponible en este horario.'
  }

  if (Object.keys(errores).length > 0) return

  guardando.value = true
  try {
    const res = await reservacionesService.guardar({
      ...form,
      personas: Number(form.personas)
    })
    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Reservación Confirmada!',
        text: `Mesa #${res.data.mesa} reservada el ${res.data.fecha} de ${String(res.data.hora).slice(0, 5)} a ${String(res.data.hora_fin).slice(0, 5)} hrs.`,
        confirmButtonColor: '#6f4e37'
      })
      await Promise.all([cargarReservaciones(), consultarMesasLibres()])
    } else {
      if (res.errors) Object.assign(errores, res.errors)
      Swal.fire({
        icon: 'warning',
        title: 'No se pudo reservar',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

async function cancelarReservacion(r) {
  const res = await reservacionesService.cambiarEstado(r.id_reservacion, 'cancelada')
  if (res.success) {
    r.estado = 'cancelada'
    await consultarMesasLibres()
    Swal.fire({
      icon: 'info',
      title: 'Reservación Cancelada',
      text: res.message,
      timer: 1400,
      showConfirmButton: false
    })
  }
}

onMounted(async () => {
  if (!esCliente.value) {
    const resCli = await clientesService.listar()
    if (resCli.success) {
      clientes.value = (resCli.data || []).filter((c) => c.estado === 'activo')
      if (clientes.value.length > 0) {
        form.cliente_id = Number(clientes.value[0].id_cliente)
      }
    }
  }
  await Promise.all([cargarReservaciones(), consultarMesasLibres()])
})
</script>

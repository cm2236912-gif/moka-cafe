<template>
  <div>
    <!-- Encabezado y botón Nuevo Usuario -->
    <div class="card-moka p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <span class="badge badge-moka mb-1">PERSONAL Y ACCESOS</span>
        <h3 class="h5 fw-bold mb-1">Administración de Usuarios, Roles y Empleados</h3>
        <p class="text-muted small mb-0">
          Registra cuentas de usuario, asigna su rol dentro del sistema y administra los datos del personal operativo.
        </p>
      </div>
      <button class="btn btn-moka mt-2 mt-md-0" @click="abrirFormularioNuevo">
        <i class="bi bi-person-plus-fill me-1"></i> Nuevo Usuario
      </button>
    </div>

    <!-- Formulario Reactivo (Alta / Edición) con v-show -->
    <div class="card-moka p-4 mb-4 border-2 border-warning" v-show="mostrarFormulario">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          <i class="bi bi-person-gear me-2 text-moka-brown"></i>
          {{ editandoId ? 'Editar Usuario #' + editandoId : 'Registrar Nuevo Usuario' }}
        </h4>
        <button type="button" class="btn-close" @click="mostrarFormulario = false"></button>
      </div>

      <form @submit.prevent="guardarUsuario" novalidate>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Nombre Completo *</label>
            <input
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.nombre }"
              v-model="form.nombre"
              @keydown="permitirSoloLetrasKeydown($event, errores, 'nombre')"
              @input="form.nombre = limpiarSoloLetras(form.nombre, errores, 'nombre')"
              placeholder="Ej. Laura Hernández"
              required
            />
            <div class="invalid-feedback d-block" v-if="errores.nombre">{{ errores.nombre }}</div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Correo Electrónico *</label>
            <input
              type="email"
              class="form-control"
              :class="{ 'is-invalid': errores.correo }"
              v-model.trim="form.correo"
              placeholder="usuario@mokacafe.com"
              required
            />
            <div class="invalid-feedback" v-if="errores.correo">{{ errores.correo }}</div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Rol en el Sistema *</label>
            <select
              class="form-select"
              :class="{ 'is-invalid': errores.rol_id }"
              v-model.number="form.rol_id"
              required
            >
              <option value="0" disabled>Selecciona un rol...</option>
              <option v-for="rol in roles" :key="rol.id_rol" :value="Number(rol.id_rol)">
                {{ rol.nombre_rol }}
              </option>
            </select>
            <div class="invalid-feedback" v-if="errores.rol_id">{{ errores.rol_id }}</div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">
              {{ editandoId ? 'Nueva Contraseña (opcional)' : 'Contraseña *' }}
            </label>
            <input
              type="password"
              class="form-control"
              :class="{ 'is-invalid': errores.contrasena }"
              v-model="form.contrasena"
              placeholder="Mínimo 8 caracteres, 1 letra y 1 número"
            />
            <div class="invalid-feedback" v-if="errores.contrasena">{{ errores.contrasena }}</div>
          </div>

          <div class="col-md-4" v-if="form.rol_id >= 1 && form.rol_id <= 4">
            <label class="form-label small fw-semibold">Puesto del Empleado</label>
            <input
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.puesto }"
              v-model="form.puesto"
              @keydown="permitirSoloLetrasKeydown($event, errores, 'puesto')"
              @input="form.puesto = limpiarSoloLetras(form.puesto, errores, 'puesto')"
              placeholder="Ej. Mesero Matutino"
            />
            <div class="invalid-feedback d-block" v-if="errores.puesto">{{ errores.puesto }}</div>
          </div>

          <div class="col-md-4" v-if="form.rol_id > 0">
            <label class="form-label small fw-semibold">Teléfono (10 dígitos)</label>
            <input
              type="text"
              inputmode="numeric"
              maxlength="10"
              class="form-control"
              :class="{ 'is-invalid': errores.telefono }"
              v-model="form.telefono"
              @keydown="permitirSoloEnterosKeydown($event, errores, 'telefono')"
              @input="form.telefono = limpiarSoloEnteros(form.telefono, 10, errores, 'telefono')"
              placeholder="4831002000"
            />
            <div class="invalid-feedback d-block" v-if="errores.telefono">{{ errores.telefono }}</div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <button type="button" class="btn btn-outline-secondary" @click="mostrarFormulario = false">
            Cancelar
          </button>
          <button type="submit" class="btn btn-moka" :disabled="guardando">
            <span v-if="guardando" class="spinner-border spinner-border-sm me-1"></span>
            <i v-else class="bi bi-save-fill me-1"></i>
            {{ editandoId ? 'Actualizar Usuario' : 'Guardar Usuario' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Tabla dinámica de Usuarios con filtro -->
    <div class="card-moka p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="h6 fw-bold mb-0">
          Usuarios Registrados ({{ usuariosFiltrados.length }})
        </h4>
        <div class="d-flex gap-2">
          <select class="form-select form-select-sm" style="width: 190px;" v-model="filtroRol">
            <option value="">Todos los roles</option>
            <option v-for="rol in roles" :key="rol.id_rol" :value="rol.nombre_rol">
              {{ rol.nombre_rol }}
            </option>
          </select>
          <input
            type="text"
            class="form-control form-control-sm"
            style="width: 240px;"
            placeholder="Buscar por nombre o correo..."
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
              <th>Correo Electrónico</th>
              <th>Rol</th>
              <th>Puesto / Teléfono</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="usuariosPaginados.length === 0">
              <td colspan="7" class="text-center text-muted py-4">
                No se encontraron usuarios que coincidan con la búsqueda.
              </td>
            </tr>
            <tr v-for="u in usuariosPaginados" :key="u.id_usuario">
              <td class="fw-bold text-moka-brown">#{{ u.id_usuario }}</td>
              <td class="fw-semibold">{{ u.nombre }}</td>
              <td>{{ u.correo }}</td>
              <td>
                <span class="badge badge-moka">{{ u.nombre_rol }}</span>
              </td>
              <td>
                <span v-if="u.puesto" class="small text-muted">
                  <i class="bi bi-person-vcard me-1"></i>{{ u.puesto }} ({{ u.telefono }})
                </span>
                <span v-else class="small text-muted">Cuenta Cliente</span>
              </td>
              <td class="text-center">
                <span
                  class="badge"
                  :class="u.estado === 'activo' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'"
                >
                  {{ u.estado }}
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button class="btn btn-outline-primary" title="Editar" @click="abrirEdicion(u)">
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                  <button
                    class="btn"
                    :class="u.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success'"
                    :title="u.estado === 'activo' ? 'Desactivar cuenta' : 'Activar cuenta'"
                    @click="alternarEstado(u)"
                  >
                    <i :class="['bi', u.estado === 'activo' ? 'bi-person-slash' : 'bi-person-check-fill']"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <TablePagination
        :total-items="usuariosFiltrados.length"
        v-model:current-page="paginaActual"
        v-model:page-size="tamanoPagina"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { usuariosService } from '../services/api'
import TablePagination from '../components/common/TablePagination.vue'
import {
  permitirSoloLetrasKeydown,
  limpiarSoloLetras,
  permitirSoloEnterosKeydown,
  limpiarSoloEnteros,
  esSoloLetras
} from '../utils/validaciones'

const usuarios = ref([])
const roles = ref([])
const busqueda = ref('')
const filtroRol = ref('')
const paginaActual = ref(1)
const tamanoPagina = ref(10)
const mostrarFormulario = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const errores = reactive({})

const form = reactive({
  nombre: '',
  correo: '',
  contrasena: '',
  rol_id: 2,
  puesto: '',
  telefono: ''
})

const usuariosFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return usuarios.value.filter((u) => {
    const coincideRol = !filtroRol.value || u.nombre_rol === filtroRol.value
    const coincideTexto =
      !q ||
      u.nombre.toLowerCase().includes(q) ||
      u.correo.toLowerCase().includes(q) ||
      (u.puesto && u.puesto.toLowerCase().includes(q)) ||
      (u.telefono && u.telefono.toLowerCase().includes(q))
    return coincideRol && coincideTexto
  })
})

const usuariosPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * tamanoPagina.value
  return usuariosFiltrados.value.slice(inicio, inicio + tamanoPagina.value)
})

watch([busqueda, filtroRol], () => {
  paginaActual.value = 1
})

function limpiarErrores() {
  Object.keys(errores).forEach((k) => delete errores[k])
}

async function cargarDatos() {
  const [resUsuarios, resRoles] = await Promise.all([
    usuariosService.listar(),
    usuariosService.roles()
  ])
  if (resUsuarios.success) usuarios.value = resUsuarios.data || []
  if (resRoles.success) roles.value = resRoles.data || []
}

function abrirFormularioNuevo() {
  limpiarErrores()
  editandoId.value = null
  form.nombre = ''
  form.correo = ''
  form.contrasena = ''
  form.rol_id = 2
  form.puesto = ''
  form.telefono = ''
  mostrarFormulario.value = true
}

function abrirEdicion(u) {
  limpiarErrores()
  editandoId.value = Number(u.id_usuario)
  form.nombre = u.nombre
  form.correo = u.correo
  form.contrasena = ''
  form.rol_id = Number(u.rol_id)
  form.puesto = u.puesto || ''
  form.telefono = u.telefono || ''
  mostrarFormulario.value = true
}

async function guardarUsuario() {
  limpiarErrores()

  if (!form.nombre || form.nombre.trim().length < 3) {
    errores.nombre = 'El nombre es obligatorio (mínimo 3 caracteres).'
  } else if (!esSoloLetras(form.nombre)) {
    errores.nombre = 'El nombre solo debe contener letras y espacios.'
  }
  if (form.puesto && !esSoloLetras(form.puesto)) {
    errores.puesto = 'El puesto solo debe contener letras y espacios.'
  }
  if (form.telefono && !/^\d{10}$/.test(form.telefono)) {
    errores.telefono = 'El teléfono debe tener exactamente 10 dígitos.'
  }
  if (!form.correo || !form.correo.includes('@')) {
    errores.correo = 'Ingresa un correo electrónico válido.'
  }
  if (!editandoId.value || form.contrasena !== '') {
    if (
      form.contrasena.length < 8 ||
      !/[A-Za-z]/.test(form.contrasena) ||
      !/[0-9]/.test(form.contrasena)
    ) {
      errores.contrasena = 'Mínimo 8 caracteres, al menos una letra y un número.'
    }
  }

  if (Object.keys(errores).length > 0) return

  guardando.value = true
  try {
    const res = editandoId.value
      ? await usuariosService.actualizar(editandoId.value, { ...form })
      : await usuariosService.guardar({ ...form })

    if (res.success) {
      Swal.fire({
        icon: 'success',
        title: '¡Operación Exitosa!',
        text: res.message,
        timer: 1600,
        showConfirmButton: false
      })
      mostrarFormulario.value = false
      await cargarDatos()
    } else {
      if (res.errors) Object.assign(errores, res.errors)
      Swal.fire({
        icon: 'error',
        title: 'No se pudo guardar',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    guardando.value = false
  }
}

async function alternarEstado(u) {
  const nuevoEstado = u.estado === 'activo' ? 'inactivo' : 'activo'
  const res = await usuariosService.cambiarEstado(u.id_usuario, nuevoEstado)
  if (res.success) {
    u.estado = nuevoEstado
    Swal.fire({
      icon: 'success',
      title: 'Estado Actualizado',
      text: res.message,
      timer: 1400,
      showConfirmButton: false
    })
  } else {
    Swal.fire({
      icon: 'warning',
      title: 'Acción no permitida',
      text: res.message,
      confirmButtonColor: '#6f4e37'
    })
  }
}

onMounted(() => {
  cargarDatos()
})
</script>

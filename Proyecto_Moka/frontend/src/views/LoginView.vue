<template>
  <div class="min-vh-100 d-flex align-items-center justify-content-center py-4 px-3" style="background: linear-gradient(135deg, #2c1810 0%, #4e3222 50%, #6f4e37 100%);">
    <div class="container" style="max-width: 980px;">
      <div class="card border-0 shadow-lg overflow-hidden" style="border-radius: 1.25rem;">
        <div class="row g-0">
          <!-- Panel izquierdo: Identidad Moka Café y cuentas rápidas -->
          <div class="col-lg-5 bg-moka-dark p-4 p-lg-5 d-flex flex-column justify-content-between text-white">
            <div>
              <div class="d-flex align-items-center gap-2 mb-3">
                <span class="fs-1">☕</span>
                <div>
                  <h1 class="h3 fw-bold mb-0 text-white">MOKA CAFÉ</h1>
                  <small class="text-moka-caramel">Gestión Integral de Cafetería</small>
                </div>
              </div>
              <p class="small text-white-50 mb-4">
                Plataforma web para la administración de pedidos, menú, mesas, reservaciones, inventario y ventas.
              </p>

              <!-- Acceso rápido para probar los 5 roles -->
              <div class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(200, 157, 102, 0.25);">
                <div class="small fw-bold text-moka-caramel mb-2">
                  <i class="bi bi-key-fill me-1"></i>Accesos Rápidos por Rol:
                </div>
                <p class="small text-white-50 mb-2" style="font-size: 0.78rem;">
                  Selecciona un perfil para autocompletar sus credenciales:
                </p>
                <div class="d-grid gap-1">
                  <button
                    v-for="cuenta in cuentasDemo"
                    :key="cuenta.rol"
                    type="button"
                    class="btn btn-sm text-start d-flex justify-content-between align-items-center py-1 px-2"
                    style="background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.12);"
                    @click="seleccionarCuentaDemo(cuenta)"
                  >
                    <span class="small"><i :class="['bi', cuenta.icono, 'me-2 text-moka-caramel']"></i>{{ cuenta.rol }}</span>
                    <span class="badge bg-dark text-moka-caramel" style="font-size: 0.7rem;">{{ cuenta.correo }}</span>
                  </button>
                </div>
              </div>
            </div>

            <div class="mt-4 pt-3 border-top border-secondary small text-white-50 text-center">
              Moka Café · Atención y Calidad en Cada Taza
            </div>
          </div>

          <!-- Panel derecho: Formularios reactivos de Inicio de Sesión y Registro -->
          <div class="col-lg-7 bg-white p-4 p-lg-5">
            <div class="d-flex gap-2 mb-4 p-1 rounded-3 bg-moka-beige">
              <button
                type="button"
                class="btn flex-grow-1 fw-semibold"
                :class="modo === 'login' ? 'btn-moka shadow-sm' : 'btn-link text-decoration-none text-dark'"
                @click="cambiarModo('login')"
              >
                <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión
              </button>
              <button
                type="button"
                class="btn flex-grow-1 fw-semibold"
                :class="modo === 'registro' ? 'btn-moka shadow-sm' : 'btn-link text-decoration-none text-dark'"
                @click="cambiarModo('registro')"
              >
                <i class="bi bi-person-plus-fill me-1"></i>Soy Cliente Nuevo
              </button>
            </div>

            <!-- Alerta de error o éxito -->
            <div v-if="mensajeAlerta" class="alert d-flex align-items-center py-2 px-3 small" :class="tipoAlerta === 'error' ? 'alert-danger' : 'alert-success'">
              <i :class="['bi me-2 fs-5', tipoAlerta === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill']"></i>
              <div>{{ mensajeAlerta }}</div>
            </div>

            <!-- FORMULARIO 1: INICIO DE SESIÓN -->
            <form v-if="modo === 'login'" @submit.prevent="enviarLogin" novalidate>
              <h2 class="h4 fw-bold text-moka-brown mb-1">Bienvenido de nuevo</h2>
              <p class="text-muted small mb-4">Ingresa tus credenciales para acceder al sistema.</p>

              <div class="mb-3">
                <label class="form-label small fw-semibold">Correo Electrónico</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-envelope-fill text-moka-brown"></i></span>
                  <input
                    type="email"
                    class="form-control"
                    :class="{ 'is-invalid': errores.correo }"
                    placeholder="ejemplo@mokacafe.com"
                    v-model.trim="formLogin.correo"
                    required
                  />
                  <div class="invalid-feedback" v-if="errores.correo">{{ errores.correo }}</div>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label small fw-semibold">Contraseña</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-moka-brown"></i></span>
                  <input
                    :type="mostrarPassword ? 'text' : 'password'"
                    class="form-control"
                    :class="{ 'is-invalid': errores.contrasena }"
                    placeholder="Ingresa tu contraseña"
                    v-model="formLogin.contrasena"
                    required
                  />
                  <button
                    type="button"
                    class="btn btn-outline-secondary"
                    @click="mostrarPassword = !mostrarPassword"
                  >
                    <i :class="['bi', mostrarPassword ? 'bi-eye-slash-fill' : 'bi-eye-fill']"></i>
                  </button>
                  <div class="invalid-feedback" v-if="errores.contrasena">{{ errores.contrasena }}</div>
                </div>
              </div>

              <button type="submit" class="btn btn-moka w-100 py-2" :disabled="enviando">
                <span v-if="enviando" class="spinner-border spinner-border-sm me-2"></span>
                <i v-else class="bi bi-cup-hot-fill me-2"></i>
                {{ enviando ? 'Verificando credenciales...' : 'Ingresar a Moka Café' }}
              </button>
            </form>

            <!-- FORMULARIO 2: REGISTRO PÚBLICO DE CLIENTES -->
            <form v-else @submit.prevent="enviarRegistro" novalidate>
              <h2 class="h4 fw-bold text-moka-brown mb-1">Crear Cuenta de Cliente</h2>
              <p class="text-muted small mb-3">
                Regístrate para consultar el menú con promociones, reservar mesas y calificar productos.
              </p>

              <div class="mb-3">
                <label class="form-label small fw-semibold">Nombre Completo</label>
                <input
                  type="text"
                  class="form-control"
                  :class="{ 'is-invalid': errores.nombre }"
                  placeholder="Ej. Ana Sofía Torres"
                  v-model="formRegistro.nombre"
                  @keydown="permitirSoloLetrasKeydown($event, errores, 'nombre')"
                  @input="formRegistro.nombre = limpiarSoloLetras(formRegistro.nombre, errores, 'nombre')"
                  required
                />
                <div class="invalid-feedback d-block" v-if="errores.nombre">{{ errores.nombre }}</div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label class="form-label small fw-semibold">Teléfono (10 dígitos)</label>
                  <input
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    class="form-control"
                    :class="{ 'is-invalid': errores.telefono }"
                    placeholder="4831234567"
                    v-model="formRegistro.telefono"
                    @keydown="permitirSoloEnterosKeydown($event, errores, 'telefono')"
                    @input="formRegistro.telefono = limpiarSoloEnteros(formRegistro.telefono, 10, errores, 'telefono')"
                    required
                  />
                  <div class="invalid-feedback d-block" v-if="errores.telefono">{{ errores.telefono }}</div>
                </div>
                <div class="col-sm-6">
                  <label class="form-label small fw-semibold">Correo Electrónico</label>
                  <input
                    type="email"
                    class="form-control"
                    :class="{ 'is-invalid': errores.correo }"
                    placeholder="cliente@correo.com"
                    v-model.trim="formRegistro.correo"
                    required
                  />
                  <div class="invalid-feedback" v-if="errores.correo">{{ errores.correo }}</div>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label small fw-semibold">Contraseña</label>
                <div class="input-group">
                  <input
                    :type="mostrarPassword ? 'text' : 'password'"
                    class="form-control"
                    :class="{ 'is-invalid': errores.contrasena }"
                    placeholder="Mínimo 8 caracteres, 1 letra y 1 número"
                    v-model="formRegistro.contrasena"
                    required
                  />
                  <button
                    type="button"
                    class="btn btn-outline-secondary"
                    @click="mostrarPassword = !mostrarPassword"
                  >
                    <i :class="['bi', mostrarPassword ? 'bi-eye-slash-fill' : 'bi-eye-fill']"></i>
                  </button>
                  <div class="invalid-feedback" v-if="errores.contrasena">{{ errores.contrasena }}</div>
                </div>
              </div>

              <button type="submit" class="btn btn-moka w-100 py-2" :disabled="enviando">
                <span v-if="enviando" class="spinner-border spinner-border-sm me-2"></span>
                <i v-else class="bi bi-person-check-fill me-2"></i>
                {{ enviando ? 'Registrando cuenta...' : 'Registrarme como Cliente' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import { authService } from '../services/api'
import { authStore } from '../stores/auth'
import {
  permitirSoloLetrasKeydown,
  limpiarSoloLetras,
  permitirSoloEnterosKeydown,
  limpiarSoloEnteros,
  esSoloLetras
} from '../utils/validaciones'

const router = useRouter()

const modo = ref('login')
const mostrarPassword = ref(false)
const enviando = ref(false)
const mensajeAlerta = ref('')
const tipoAlerta = ref('error')
const errores = reactive({})

const formLogin = reactive({
  correo: 'admin@mokacafe.com',
  contrasena: 'Moka2026'
})

const formRegistro = reactive({
  nombre: '',
  telefono: '',
  correo: '',
  contrasena: ''
})

const cuentasDemo = [
  { rol: 'Administrador', correo: 'admin@mokacafe.com', icono: 'bi-shield-lock-fill' },
  { rol: 'Mesero', correo: 'mesero@mokacafe.com', icono: 'bi-person-badge-fill' },
  { rol: 'Cocina', correo: 'cocina@mokacafe.com', icono: 'bi-fire' },
  { rol: 'Encargado de inventario', correo: 'inventario@mokacafe.com', icono: 'bi-box-seam-fill' },
  { rol: 'Cliente', correo: 'cliente@mokacafe.com', icono: 'bi-cup-straw' }
]

function limpiarErrores() {
  mensajeAlerta.value = ''
  Object.keys(errores).forEach((k) => delete errores[k])
}

function cambiarModo(nuevoModo) {
  modo.value = nuevoModo
  limpiarErrores()
}

function seleccionarCuentaDemo(cuenta) {
  modo.value = 'login'
  limpiarErrores()
  formLogin.correo = cuenta.correo
  formLogin.contrasena = 'Moka2026'
}

async function enviarLogin() {
  limpiarErrores()

  if (!formLogin.correo || !formLogin.correo.includes('@')) {
    errores.correo = 'Ingresa un correo electrónico válido.'
  }
  if (!formLogin.contrasena) {
    errores.contrasena = 'Ingresa tu contraseña.'
  }
  if (Object.keys(errores).length > 0) return

  enviando.value = true
  try {
    const res = await authService.login({
      correo: formLogin.correo,
      contrasena: formLogin.contrasena
    })

    if (res.success && res.data?.usuario) {
      authStore.establecerSesion(res.data.usuario, res.data?.token || '')

      await Swal.fire({
        icon: 'success',
        title: '¡Sesión Iniciada!',
        text: `${res.message} (${res.data.usuario.rol})`,
        timer: 1600,
        showConfirmButton: false
      })

      router.push(res.data.redirect || '/dashboard')
    } else {
      tipoAlerta.value = 'error'
      mensajeAlerta.value = res.message || 'Credenciales incorrectas.'
      if (res.errors) {
        Object.assign(errores, res.errors)
      }
    }
  } catch {
    tipoAlerta.value = 'error'
    mensajeAlerta.value = 'Error de conexión con el servidor.'
  } finally {
    enviando.value = false
  }
}

async function enviarRegistro() {
  limpiarErrores()

  if (!formRegistro.nombre || formRegistro.nombre.trim().length < 3) {
    errores.nombre = 'El nombre debe tener al menos 3 caracteres.'
  } else if (!esSoloLetras(formRegistro.nombre)) {
    errores.nombre = 'El nombre solo debe contener letras y espacios.'
  }
  if (!/^\d{10}$/.test(formRegistro.telefono)) {
    errores.telefono = 'Ingresa un teléfono válido de 10 dígitos.'
  }
  if (!formRegistro.correo || !formRegistro.correo.includes('@')) {
    errores.correo = 'Ingresa un correo electrónico válido.'
  }
  if (
    formRegistro.contrasena.length < 8 ||
    !/[A-Za-z]/.test(formRegistro.contrasena) ||
    !/[0-9]/.test(formRegistro.contrasena)
  ) {
    errores.contrasena = 'Mínimo 8 caracteres, al menos una letra y un número.'
  }

  if (Object.keys(errores).length > 0) return

  enviando.value = true
  try {
    const res = await authService.registro({ ...formRegistro })

    if (res.success) {
      await Swal.fire({
        icon: 'success',
        title: '¡Cuenta Creada!',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })

      formLogin.correo = formRegistro.correo
      formLogin.contrasena = formRegistro.contrasena
      formRegistro.nombre = ''
      formRegistro.telefono = ''
      formRegistro.correo = ''
      formRegistro.contrasena = ''
      cambiarModo('login')
    } else {
      tipoAlerta.value = 'error'
      mensajeAlerta.value = res.message || 'No fue posible registrar la cuenta.'
      if (res.errors) {
        Object.assign(errores, res.errors)
      }
    }
  } catch {
    tipoAlerta.value = 'error'
    mensajeAlerta.value = 'Error al comunicarse con el servidor.'
  } finally {
    enviando.value = false
  }
}
</script>

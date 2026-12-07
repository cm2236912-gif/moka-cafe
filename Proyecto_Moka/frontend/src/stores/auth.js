import { reactive } from 'vue'
import { authService, setAuthToken, clearAuthToken } from '../services/api'

/**
 * Store reactivo de autenticación y control de permisos por rol (RN-03, RN-04).
 */
export const authStore = reactive({
  usuario: null,
  autenticado: false,
  cargando: false,

  establecerSesion(datosUsuario, token = '') {
    this.usuario = datosUsuario
    this.autenticado = !!datosUsuario
    if (token) {
      setAuthToken(token)
    }
  },

  limpiarSesion() {
    this.usuario = null
    this.autenticado = false
    clearAuthToken()
  },

  async verificarSesionServidor() {
    this.cargando = true
    try {
      const res = await authService.sesion()
      if (res.success && res.data?.usuario) {
        this.establecerSesion(res.data.usuario, res.data?.token || '')
      } else {
        this.limpiarSesion()
      }
    } catch {
      this.limpiarSesion()
    } finally {
      this.cargando = false
    }
  },

  tieneRol(rolesPermitidos = []) {
    if (!this.autenticado || !this.usuario) return false
    if (!rolesPermitidos || rolesPermitidos.length === 0) return true
    return rolesPermitidos.includes(this.usuario.rol)
  }
})

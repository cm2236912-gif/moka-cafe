/**
 * Servicio centralizado de comunicación asíncrona (Unidad 2: AJAX / Fetch API / JSON)
 * Conecta los componentes de Vue.js 3 con los controladores MVC de CodeIgniter 4.
 */

const AUTH_TOKEN_KEY = 'moka_auth_token'

export const getAuthToken = () => {
  if (typeof window === 'undefined') return ''
  try {
    return window.sessionStorage.getItem(AUTH_TOKEN_KEY) || ''
  } catch {
    return ''
  }
}

export const setAuthToken = (token) => {
  if (typeof window === 'undefined') return
  try {
    if (token) {
      window.sessionStorage.setItem(AUTH_TOKEN_KEY, token)
    } else {
      window.sessionStorage.removeItem(AUTH_TOKEN_KEY)
    }
  } catch {
    // Ignorar si sessionStorage no está disponible
  }
}

export const clearAuthToken = () => {
  setAuthToken('')
}

export const getBaseUrl = () => {
  const envUrl = (import.meta.env.VITE_API_URL || '').trim().replace(/\/+$/, '')
  if (envUrl) {
    return envUrl
  }
  if (typeof window !== 'undefined' && window.MOKA_BASE_URL) {
    return String(window.MOKA_BASE_URL).trim().replace(/\/+$/, '')
  }
  return ''
}

function anexarTokenAUrl(url) {
  const token = getAuthToken()
  if (!token) return url
  const separador = url.includes('?') ? '&' : '?'
  return `${url}${separador}token=${encodeURIComponent(token)}`
}

export async function apiRequest(endpoint, options = {}) {
  const baseUrl = getBaseUrl()
  const cleanEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`
  const url = `${baseUrl}${cleanEndpoint}`

  const headers = {
    Accept: 'application/json',
    ...(options.headers || {})
  }

  const token = getAuthToken()
  if (token && !headers.Authorization) {
    headers.Authorization = `Bearer ${token}`
  }

  // Si el cuerpo no es FormData, enviamos JSON estándar
  if (!(options.body instanceof FormData) && options.body && typeof options.body === 'object') {
    headers['Content-Type'] = 'application/json'
    options.body = JSON.stringify(options.body)
  }

  const response = await fetch(url, {
    credentials: 'include',
    ...options,
    headers
  })

  const data = await response.json().catch(() => ({
    success: false,
    message: 'La respuesta del servidor no tiene un formato JSON válido.'
  }))

  return {
    ok: response.ok,
    status: response.status,
    ...data
  }
}

export const api = {
  get: (endpoint) => apiRequest(endpoint, { method: 'GET' }),
  post: (endpoint, body) => apiRequest(endpoint, { method: 'POST', body }),
  put: (endpoint, body) => apiRequest(endpoint, { method: 'PUT', body }),
  delete: (endpoint, body) => apiRequest(endpoint, { method: 'DELETE', body })
}

/**
 * Servicios modulares por entidad del patrón MVC (RF-01 a RF-15)
 */
export const authService = {
  login: (credenciales) => api.post('/api/auth/login', credenciales),
  registro: (datos) => api.post('/api/auth/registro', datos),
  logout: () => api.post('/api/auth/logout'),
  sesion: () => api.get('/api/auth/sesion')
}

export const dashboardService = {
  obtenerResumen: () => api.get('/api/dashboard')
}

export const usuariosService = {
  listar: () => api.get('/api/usuarios'),
  roles: () => api.get('/api/usuarios/roles'),
  guardar: (datos) => api.post('/api/usuarios', datos),
  actualizar: (id, datos) => api.put(`/api/usuarios/${id}`, datos),
  cambiarEstado: (id, estado) => api.post(`/api/usuarios/${id}/estado`, { estado })
}

export const clientesService = {
  listar: (busqueda = '') => api.get(`/api/clientes?q=${encodeURIComponent(busqueda)}`),
  historial: (id) => api.get(`/api/clientes/${id}/historial`),
  guardar: (datos) => api.post('/api/clientes', datos),
  actualizar: (id, datos) => api.put(`/api/clientes/${id}`, datos),
  cambiarEstado: (id, estado) => api.post(`/api/clientes/${id}/estado`, { estado })
}

export const categoriasService = {
  listar: () => api.get('/api/categorias'),
  guardar: (datos) => api.post('/api/categorias', datos),
  actualizar: (id, datos) => api.put(`/api/categorias/${id}`, datos),
  cambiarEstado: (id, estado) => api.post(`/api/categorias/${id}/estado`, { estado })
}

export const productosService = {
  listar: (params = {}) => {
    const qs = new URLSearchParams(params).toString()
    return api.get(`/api/productos${qs ? '?' + qs : ''}`)
  },
  guardar: (formData) => api.post('/api/productos', formData),
  actualizar: (id, formData) => api.post(`/api/productos/${id}`, formData),
  cambiarEstado: (id, estado) => api.post(`/api/productos/${id}/estado`, { estado })
}

export const menuService = {
  listar: (categoriaId = '') => api.get(`/api/menu${categoriaId ? '?categoria=' + categoriaId : ''}`)
}

export const pedidosService = {
  listar: () => api.get('/api/pedidos'),
  pendientes: () => api.get('/api/pedidos/pendientes'),
  estados: () => api.get('/api/pedidos/estados'),
  guardar: (datos) => api.post('/api/pedidos', datos),
  cambiarEstado: (id, estado_id) => api.post(`/api/pedidos/${id}/estado`, { estado_id })
}

export const pagosService = {
  listar: () => api.get('/api/pagos'),
  guardar: (datos) => api.post('/api/pagos', datos),
  urlComprobantePdf: (idPago, recibido = '') =>
    anexarTokenAUrl(
      `${getBaseUrl()}/api/pagos/${idPago}/comprobante-pdf${recibido !== '' ? '?recibido=' + encodeURIComponent(recibido) : ''}`
    )
}

export const mesasService = {
  listar: () => api.get('/api/mesas'),
  guardar: (datos) => api.post('/api/mesas', datos),
  actualizar: (id, datos) => api.put(`/api/mesas/${id}`, datos),
  cambiarEstado: (id, estado) => api.post(`/api/mesas/${id}/estado`, { estado })
}

export const reservacionesService = {
  listar: (fecha = '') => api.get(`/api/reservaciones${fecha ? '?fecha=' + fecha : ''}`),
  disponibilidad: (fecha, hora, horaFin, personas) =>
    api.get(
      `/api/reservaciones/disponibilidad?fecha=${encodeURIComponent(fecha)}&hora=${encodeURIComponent(hora)}&hora_fin=${encodeURIComponent(horaFin)}&personas=${encodeURIComponent(personas)}`
    ),
  guardar: (datos) => api.post('/api/reservaciones', datos),
  cambiarEstado: (id, estado) => api.post(`/api/reservaciones/${id}/estado`, { estado })
}

export const inventarioService = {
  listarIngredientes: () => api.get('/api/inventario/ingredientes'),
  alertas: () => api.get('/api/inventario/alertas'),
  listarMovimientos: () => api.get('/api/inventario/movimientos'),
  guardarIngrediente: (datos) => api.post('/api/inventario/ingredientes', datos),
  actualizarIngrediente: (id, datos) => api.put(`/api/inventario/ingredientes/${id}`, datos),
  registrarMovimiento: (datos) => api.post('/api/inventario/movimiento', datos)
}

export const promocionesService = {
  listar: () => api.get('/api/promociones'),
  guardar: (datos) => api.post('/api/promociones', datos),
  actualizar: (id, datos) => api.put(`/api/promociones/${id}`, datos),
  cambiarEstado: (id, estado) => api.post(`/api/promociones/${id}/estado`, { estado })
}

export const resenasService = {
  listar: (productoId = '') => api.get(`/api/resenas${productoId ? '?producto_id=' + productoId : ''}`),
  guardar: (datos) => api.post('/api/resenas', datos)
}

export const reportesService = {
  ventas: (fechaInicio = '', fechaFin = '') =>
    api.get(`/api/reportes/ventas?fecha_inicio=${encodeURIComponent(fechaInicio)}&fecha_fin=${encodeURIComponent(fechaFin)}`),
  topProductos: (fechaInicio = '', fechaFin = '') =>
    api.get(`/api/reportes/top-productos?fecha_inicio=${encodeURIComponent(fechaInicio)}&fecha_fin=${encodeURIComponent(fechaFin)}`),
  urlExportarPdf: (fechaInicio = '', fechaFin = '') =>
    anexarTokenAUrl(
      `${getBaseUrl()}/api/reportes/exportar-pdf?fecha_inicio=${encodeURIComponent(fechaInicio)}&fecha_fin=${encodeURIComponent(fechaFin)}`
    ),
  urlExportarExcel: (fechaInicio = '', fechaFin = '') =>
    anexarTokenAUrl(
      `${getBaseUrl()}/api/reportes/exportar-excel?fecha_inicio=${encodeURIComponent(fechaInicio)}&fecha_fin=${encodeURIComponent(fechaFin)}`
    )
}

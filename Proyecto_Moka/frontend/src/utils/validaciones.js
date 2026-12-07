/**
 * Utilidades de validación estricta con retroalimentación visual inmediata en rojo.
 * Bloquea caracteres inválidos al teclear o pegar y muestra el mensaje de error debajo del campo.
 */

const TECLAS_CONTROL = [
  'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
  'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
  'Home', 'End'
]

export const REGEX_SOLO_LETRAS = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+$/
export const REGEX_SOLO_DIGITOS = /^\d+$/
export const REGEX_DECIMAL = /^\d+(\.\d{1,2})?$/

export const MSG_SOLO_LETRAS = 'Solo se permiten letras y espacios (no números ni símbolos).'
export const MSG_SOLO_ENTEROS = 'Solo se permiten números enteros (no letras ni símbolos).'
export const MSG_SOLO_DECIMALES = 'Solo se permiten números y punto decimal (no letras).'

/**
 * Permite únicamente letras (con acentos y ñ) y espacios en @keydown.
 * Si el usuario intenta escribir un número o símbolo, lo bloquea y activa el mensaje en rojo.
 */
export function permitirSoloLetrasKeydown(event, erroresObj = null, campo = null) {
  if (event.ctrlKey || event.metaKey || event.altKey || TECLAS_CONTROL.includes(event.key)) {
    return
  }
  if (!/^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]$/.test(event.key)) {
    event.preventDefault()
    if (erroresObj && campo) {
      erroresObj[campo] = MSG_SOLO_LETRAS
    }
  } else if (erroresObj && campo && erroresObj[campo]) {
    delete erroresObj[campo]
  }
}

/**
 * Limpia caracteres inválidos al pegar texto en un campo de solo letras y muestra mensaje en rojo si había inválidos.
 */
export function limpiarSoloLetras(valor = '', erroresObj = null, campo = null) {
  const original = String(valor)
  const sinInvalidos = original.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]/g, '')
  if (sinInvalidos !== original && erroresObj && campo) {
    erroresObj[campo] = MSG_SOLO_LETRAS
  }
  return sinInvalidos.replace(/\s{2,}/g, ' ')
}

/**
 * Permite únicamente dígitos 0-9 en @keydown.
 * Si el usuario intenta escribir letras o símbolos, los bloquea y activa el mensaje en rojo.
 */
export function permitirSoloEnterosKeydown(event, erroresObj = null, campo = null) {
  if (event.ctrlKey || event.metaKey || event.altKey || TECLAS_CONTROL.includes(event.key)) {
    return
  }
  if (!/^[0-9]$/.test(event.key)) {
    event.preventDefault()
    if (erroresObj && campo) {
      erroresObj[campo] = MSG_SOLO_ENTEROS
    }
  } else if (erroresObj && campo && erroresObj[campo]) {
    delete erroresObj[campo]
  }
}

/**
 * Limpia letras o símbolos dejando solo dígitos 0-9 y muestra mensaje en rojo si se intentaron pegar caracteres inválidos.
 */
export function limpiarSoloEnteros(valor = '', maxLen = null, erroresObj = null, campo = null) {
  const original = String(valor)
  const sinInvalidos = original.replace(/\D/g, '')
  if (sinInvalidos !== original && erroresObj && campo) {
    erroresObj[campo] = MSG_SOLO_ENTEROS
  }
  return maxLen !== null ? sinInvalidos.slice(0, maxLen) : sinInvalidos
}

/**
 * Permite únicamente dígitos 0-9 y un solo punto decimal en @keydown.
 * Si el usuario intenta escribir letras, signos o un segundo punto, lo bloquea y activa el mensaje en rojo.
 */
export function permitirSoloDecimalesKeydown(event, erroresObj = null, campo = null) {
  if (event.ctrlKey || event.metaKey || event.altKey || TECLAS_CONTROL.includes(event.key)) {
    return
  }
  const actual = String(event.target?.value ?? '')
  if (event.key === '.') {
    if (actual.includes('.')) {
      event.preventDefault()
      if (erroresObj && campo) {
        erroresObj[campo] = 'Solo se permite un punto decimal.'
      }
    } else if (erroresObj && campo && erroresObj[campo]) {
      delete erroresObj[campo]
    }
    return
  }
  if (!/^[0-9]$/.test(event.key)) {
    event.preventDefault()
    if (erroresObj && campo) {
      erroresObj[campo] = MSG_SOLO_DECIMALES
    }
  } else if (erroresObj && campo && erroresObj[campo]) {
    delete erroresObj[campo]
  }
}

/**
 * Sanitiza un valor decimal y muestra mensaje en rojo si contenía caracteres no numéricos.
 */
export function limpiarSoloDecimales(valor = '', erroresObj = null, campo = null) {
  const original = String(valor)
  let texto = original.replace(/[^0-9.]/g, '')
  if (texto !== original && erroresObj && campo) {
    erroresObj[campo] = MSG_SOLO_DECIMALES
  }
  const partes = texto.split('.')
  if (partes.length > 2) {
    texto = partes[0] + '.' + partes.slice(1).join('')
    if (erroresObj && campo) {
      erroresObj[campo] = 'Solo se permite un punto decimal.'
    }
  }
  if (partes.length === 2 && partes[1].length > 2) {
    texto = partes[0] + '.' + partes[1].slice(0, 2)
  }
  return texto
}

export function esSoloLetras(texto = '') {
  return REGEX_SOLO_LETRAS.test(String(texto).trim())
}

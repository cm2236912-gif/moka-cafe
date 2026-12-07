<template>
  <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 border-top gap-2">
    <div class="d-flex align-items-center gap-2 small text-muted">
      <span>Mostrar</span>
      <select
        class="form-select form-select-sm"
        style="width: auto;"
        :value="pageSize"
        @change="cambiarTamano(Number($event.target.value))"
      >
        <option v-for="op in opcionesTamano" :key="op" :value="op">{{ op }}</option>
      </select>
      <span>
        · Mostrando <strong>{{ inicio }}</strong>–<strong>{{ fin }}</strong> de <strong>{{ totalItems }}</strong> registros
      </span>
    </div>

    <nav aria-label="Paginación de tabla" v-if="totalPaginas > 1">
      <ul class="pagination pagination-sm mb-0">
        <li class="page-item" :class="{ disabled: currentPage <= 1 }">
          <button
            type="button"
            class="page-link"
            :disabled="currentPage <= 1"
            @click="irAPagina(currentPage - 1)"
          >
            Anterior
          </button>
        </li>

        <li
          class="page-item"
          v-for="p in paginasVisibles"
          :key="p"
          :class="{ active: p === currentPage }"
        >
          <button
            type="button"
            class="page-link"
            :style="p === currentPage ? 'background-color: #6f4e37; border-color: #6f4e37; color: #fff;' : 'color: #6f4e37;'"
            @click="irAPagina(p)"
          >
            {{ p }}
          </button>
        </li>

        <li class="page-item" :class="{ disabled: currentPage >= totalPaginas }">
          <button
            type="button"
            class="page-link"
            :disabled="currentPage >= totalPaginas"
            @click="irAPagina(currentPage + 1)"
          >
            Siguiente
          </button>
        </li>
      </ul>
    </nav>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'

const props = defineProps({
  totalItems: { type: Number, required: true },
  currentPage: { type: Number, default: 1 },
  pageSize: { type: Number, default: 5 },
  opcionesTamano: { type: Array, default: () => [5, 10, 25, 50] }
})

const emit = defineEmits(['update:currentPage', 'update:pageSize'])

const totalPaginas = computed(() => {
  return Math.max(1, Math.ceil(props.totalItems / props.pageSize))
})

const inicio = computed(() => {
  if (props.totalItems === 0) return 0
  return (props.currentPage - 1) * props.pageSize + 1
})

const fin = computed(() => {
  return Math.min(props.totalItems, props.currentPage * props.pageSize)
})

const paginasVisibles = computed(() => {
  const total = totalPaginas.value
  const actual = props.currentPage
  const maxBotones = 5
  let desde = Math.max(1, actual - 2)
  let hasta = Math.min(total, desde + maxBotones - 1)
  desde = Math.max(1, hasta - maxBotones + 1)

  const lista = []
  for (let i = desde; i <= hasta; i++) {
    lista.push(i)
  }
  return lista
})

watch(totalPaginas, (nuevoTotal) => {
  if (props.currentPage > nuevoTotal) {
    emit('update:currentPage', nuevoTotal)
  }
})

function irAPagina(pagina) {
  if (pagina >= 1 && pagina <= totalPaginas.value) {
    emit('update:currentPage', pagina)
  }
}

function cambiarTamano(nuevoTamano) {
  emit('update:pageSize', nuevoTamano)
  emit('update:currentPage', 1)
}
</script>

<template>
  <div class="d-inline-flex align-items-center gap-1">
    <button
      v-for="estrella in 5"
      :key="estrella"
      type="button"
      class="btn btn-link p-0 text-decoration-none border-0"
      :disabled="soloLectura"
      @click="seleccionar(estrella)"
    >
      <i
        class="bi fs-5"
        :class="estrella <= Math.round(modelValue) ? 'bi-star-fill text-warning' : 'bi-star text-muted'"
      ></i>
    </button>
    <span class="small fw-semibold text-muted ms-1" v-if="mostrarNumero">
      ({{ Number(modelValue).toFixed(1) }})
    </span>
  </div>
</template>

<script setup>
const props = defineProps({
  modelValue: { type: Number, default: 5 },
  soloLectura: { type: Boolean, default: false },
  mostrarNumero: { type: Boolean, default: true }
})

const emit = defineEmits(['update:modelValue'])

function seleccionar(valor) {
  if (!props.soloLectura) {
    emit('update:modelValue', valor)
  }
}
</script>

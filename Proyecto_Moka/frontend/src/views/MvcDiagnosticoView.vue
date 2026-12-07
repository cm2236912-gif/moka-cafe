<template>
  <div>
    <div class="card-moka p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center">
        <div>
          <span class="badge badge-moka mb-2">UNIDADES 1, 2, 3 Y 4 — ARQUITECTURA MVC</span>
          <h3 class="h4 fw-bold mb-1">Verificación de los 18 Modelos MVC en CodeIgniter 4 y MySQL</h3>
          <p class="text-muted small mb-0">
            Comprobación en tiempo real de las 18 tablas de <code>moka_cafe_db</code>, los 18 Modelos y los componentes reutilizables de Vue.js 3.
          </p>
        </div>
        <button class="btn btn-sm btn-moka mt-2 mt-md-0" @click="verificarConexion(true)" :disabled="cargando">
          <i class="bi bi-arrow-clockwise me-1"></i> Probar Fetch API (/api/status)
        </button>
      </div>
    </div>

    <div class="card-moka p-4 mb-4">
      <h4 class="h6 fw-bold mb-3">
        <i class="bi bi-boxes me-2 text-moka-brown"></i>Prueba de Componentes Reutilizables Vue.js 3 (Props y Eventos)
      </h4>
      <div class="row g-3 align-items-center">
        <div class="col-md-5">
          <div class="p-3 rounded-3 bg-light border">
            <div class="fw-semibold mb-1">Componente <code>StarRating.vue</code> (RN-30)</div>
            <p class="small text-muted mb-2">Comunicación reactiva con <code>v-model</code> y <code>$emit</code>:</p>
            <StarRating v-model="calificacionDemo" />
          </div>
        </div>
        <div class="col-md-7">
          <MesaCard
            :mesa="mesaDemo"
            :permitirCambio="true"
            @cambiar-estado="actualizarMesaDemo"
          />
        </div>
      </div>
    </div>

    <div class="card-moka p-4" v-if="estadoServidor && estadoServidor.data">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h4 class="h6 fw-bold mb-0">
          <i class="bi bi-table me-2 text-moka-brown"></i>18 Modelos de CodeIgniter 4 Conectados a <code>moka_cafe_db</code>
        </h4>
        <div class="input-group input-group-sm" style="max-width: 280px;">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input
            type="text"
            class="form-control"
            placeholder="Filtrar modelo o tabla..."
            v-model="filtroModelo"
          />
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Clase Modelo (<code>backend/app/Models/</code>)</th>
              <th>Tabla en MySQL</th>
              <th class="text-center">Registros</th>
              <th class="text-center">Estado</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in modelosFiltrados" :key="item.modelo">
              <td class="fw-bold text-moka-brown">{{ idx + 1 }}</td>
              <td><code>App\Models\{{ item.modelo }}</code></td>
              <td><span class="badge badge-moka">{{ item.tabla }}</span></td>
              <td class="text-center fw-semibold">{{ item.registros }}</td>
              <td class="text-center">
                <span class="badge bg-success-subtle text-success">Conectado</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import Swal from 'sweetalert2'
import { api } from '../services/api'
import MesaCard from '../components/common/MesaCard.vue'
import StarRating from '../components/common/StarRating.vue'

const cargando = ref(false)
const estadoServidor = ref(null)
const filtroModelo = ref('')
const calificacionDemo = ref(5)
const mesaDemo = ref({
  id_mesa: 1,
  numero_mesa: 1,
  capacidad: 4,
  estado: 'disponible'
})

function actualizarMesaDemo(ev) {
  mesaDemo.value.estado = ev.estado
}

const modelosFiltrados = computed(() => {
  const lista = estadoServidor.value?.data?.modelos_mvc || []
  const q = filtroModelo.value.trim().toLowerCase()
  if (!q) return lista
  return lista.filter((m) => m.modelo.toLowerCase().includes(q) || m.tabla.toLowerCase().includes(q))
})

async function verificarConexion(mostrarAlerta = false) {
  cargando.value = true
  try {
    const res = await api.get('/api/status')
    estadoServidor.value = res
    if (mostrarAlerta) {
      Swal.fire({
        icon: res.success ? 'success' : 'error',
        title: res.success ? '¡18 Modelos MVC Verificados!' : 'Error',
        text: res.message,
        confirmButtonColor: '#6f4e37'
      })
    }
  } finally {
    cargando.value = false
  }
}

onMounted(() => {
  verificarConexion(false)
})
</script>

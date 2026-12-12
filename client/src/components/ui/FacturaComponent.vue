<script setup>
import { useDescargarPDF } from '@/composables/useFacturas';
import { computed } from 'vue';

const props = defineProps({
  factura: {
    type: Object,
    required: true,
  },
});

// Texto que enlaza una factura original con su rectificativa
const textoRectificativa = computed(() => {
  const r = props.factura.rectificativas?.[0];
  if (!r) return null;
  return r.codigo ? `Rectificada por ${r.codigo}` : `Rectificativa en borrador`;
});

// Una rectificativa negativa es una devolución de dinero al cliente
const esDevolucion = computed(
  () => props.factura.serie === 'R' && Number(props.factura.monto) < 0,
);

const etiquetaEstado = computed(() => {
  const pendiente = props.factura.estado === 'pendiente';
  if (esDevolucion.value) return pendiente ? 'DEVOLVER' : 'DEVUELTA';
  return pendiente ? 'PDTE.' : 'PAGADA';
});
const emit = defineEmits(['toggle-estado', 'eliminar', 'editar', 'rectificar']);

const { descargarPDF, descargando } = useDescargarPDF();

function formatearFecha(fecha) {
  return new Date(fecha).toLocaleDateString('es-ES', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  });
}
</script>

<template>
  <!-- DESKTOP: grid de 12 columnas alineado con la cabecera               -->
  <!-- MÓVIL:   flex column con dos filas internas                         -->
  <div
    data-cy="fila-factura"
    class="border-b border-slate-100 hover:bg-slate-50/50 transition px-4 py-4 flex flex-col gap-2 md:grid md:grid-cols-12 md:gap-2 md:items-center md:py-3"
  >
    <!-- Código · col-span-2 -->
    <div class="md:col-span-2">
      <span
        v-if="factura.situacion === 'borrador'"
        class="inline-block px-2 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500"
        >BORRADOR
      </span>
      <span v-else class="font-mono font-bold text-slate-900 text-sm">{{
        factura.codigo
      }}</span>
      <span
        v-if="factura.serie === 'R' && factura.rectificada"
        class="block text-[10px] text-slate-400"
        >Rectifica {{ factura.rectificada.codigo }}</span
      >
      <span
        v-else-if="textoRectificativa"
        class="block text-[10px] text-amber-600"
        >{{ textoRectificativa }}</span
      >
    </div>

    <!-- Cliente / Concepto · col-span-3 -->
    <div class="md:col-span-3 min-w-0">
      <div class="font-medium text-slate-800 truncate">
        {{ factura.cliente?.nombre }}
      </div>
      <div class="text-xs text-slate-400 truncate">{{ factura.concepto }}</div>
    </div>

    <!-- Fecha · col-span-2 -->
    <div class="md:col-span-2 text-sm text-slate-500">
      {{ formatearFecha(factura.fecha_emision) }}
    </div>

    <!-- Monto · col-span-2 -->
    <div class="md:col-span-2">
      <span class="font-bold text-slate-900">{{ factura.monto }}€</span>
      <span
        v-if="factura.iva_monto > 0"
        class="block text-[10px] text-slate-400"
        >IVA incl.</span
      >
    </div>

    <!-- Estado · col-span-1 -->
    <div class="md:col-span-1">
      <button
        @click="emit('toggle-estado', factura)"
        :disabled="factura.situacion === 'borrador'"
        :class="
          factura.estado === 'pendiente'
            ? 'bg-amber-100 text-amber-700'
            : 'bg-emerald-100 text-emerald-700'
        "
        class="inline-block px-2 py-1 rounded-full text-xs font-bold cursor-pointer disabled:cursor-not-allowed hover:opacity-80 transition whitespace-nowrap"
        :title="
          esDevolucion
            ? 'Rectificativa negativa: dinero a devolver al cliente'
            : null
        "
      >
        {{ etiquetaEstado }}
      </button>
    </div>

    <!-- Acciones · col-span-2 -->
    <div class="md:col-span-2 flex items-center justify-center gap-1">
      <!-- <a
        target="_blank"
        class="text-purple-600 hover:bg-purple-100 px-2 py-1 rounded border border-principal/20 text-xs font-bold transition"
      >
        PDF
      </a> -->
      <button
        @click="descargarPDF(factura)"
        :disabled="descargando"
        class="text-purple-600 hover:bg-purple-100 px-2 py-1 rounded border border-purple-600/20 text-xs font-bold transition disabled:opacity-50"
      >
        {{
          descargando
            ? '...'
            : factura.situacion === 'borrador'
              ? 'Emitir PDF'
              : 'PDF'
        }}
      </button>

      <button
        v-if="factura.situacion === 'emitida' && factura.serie !== 'R'"
        @click="emit('rectificar', factura)"
        class="text-amber-600 hover:bg-amber-50 px-2 py-1 rounded border border-amber-600/20 text-xs font-bold transition"
        title="Crear una factura rectificativa"
      >
        Rectif.
      </button>

      <button
        v-if="factura.situacion === 'borrador' && factura.serie === 'B'"
        @click="emit('editar', factura)"
        class="text-slate-400 hover:text-purple-600 transition p-1 rouded hover:bg-purple-50"
        title="Editar borrador"
      >
        <svg
          width="16"
          height="16"
          viewBox="0 0 24 24"
          fill="none"
          xmlns="http://www.w3.org/2000/svg"
        >
          <path
            d="M4 20H8L18.5 9.5C19.3 8.7 19.3 7.4 18.5 6.6L17.4 5.5C16.6 4.7 15.3 4.7 14.5 5.5L4 16V20Z M13.5 6.5L17.5 10.5"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
        </svg>
      </button>
      <button
        v-if="factura.situacion === 'borrador'"
        @click="emit('eliminar', factura.id)"
        class="text-red-400 hover:text-red-600 transition p-1 rounded hover:bg-red-50"
        title="Eliminar borrador"
      >
        <svg
          width="16"
          height="16"
          viewBox="0 0 24 24"
          fill="none"
          xmlns="http://www.w3.org/2000/svg"
        >
          <path
            d="M4 6H20M16 6L15.7294 5.18807C15.4671 4.40125 15.3359 4.00784 15.0927 3.71698C14.8779 3.46013 14.6021 3.26132 14.2905 3.13878C13.9376 3 13.523 3 12.6936 3H11.3064C10.477 3 10.0624 3 9.70951 3.13878C9.39792 3.26132 9.12208 3.46013 8.90729 3.71698C8.66405 4.00784 8.53292 4.40125 8.27064 5.18807L8 6M18 6V16.2C18 17.8802 18 18.7202 17.673 19.362C17.3854 19.9265 16.9265 20.3854 16.362 20.673C15.7202 21 14.8802 21 13.2 21H10.8C9.11984 21 8.27976 21 7.63803 20.673C7.07354 20.3854 6.6146 19.9265 6.32698 19.362C6 18.7202 6 17.8802 6 16.2V6M14 10V17M10 10V17"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
        </svg>
      </button>
    </div>
  </div>
</template>

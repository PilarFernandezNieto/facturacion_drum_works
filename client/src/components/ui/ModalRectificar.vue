<script setup>
import { useRectificarFactura } from '@/composables/useFacturas';
import { formatearEuros } from '@/composables/useHistorial';
import { MOTIVOS_RECTIFICACION } from '@/utils/motivosRectificacion';
import { notifyError, toast } from '@/utils/swal';
import { reactive, computed, ref } from 'vue';
import InputError from '../InputError.vue';

const emit = defineEmits(['close']);
const props = defineProps({
  factura: {
    type: Object,
    required: true,
  },
});

const { mutateAsync: rectificar, isPending } = useRectificarFactura();
const formulario = reactive({
  subtotal: props.factura.subtotal,
  iva_porcentaje: props.factura.iva_porcentaje,
  irpf_porcentaje: props.factura.irpf_porcentaje,
  concepto: props.factura.concepto,
  metodo_rectificacion: 'sustitucion',
  motivo_codigo: '',
  motivo_texto: '',
});
const errores = ref({});

function aNumero(valor) {
  return parseFloat(valor) || 0;
}

// Importe total que debería tener la factura con los datos corregidos
const totalCorrecto = computed(() => {
  const base = aNumero(formulario.subtotal);
  const iva = (base * aNumero(formulario.iva_porcentaje)) / 100;
  const irpf = (base * aNumero(formulario.irpf_porcentaje)) / 100;
  return base + iva - irpf;
});

// Lo que guardará la rectificativa: correcto menos lo que se facturó
const diferencia = computed(
  () => totalCorrecto.value - aNumero(props.factura.monto),
);

const pideTexto = computed(() => formulario.motivo_codigo === 'otro');

async function guardar() {
  errores.value = {};
  try {
    await rectificar({ id: props.factura.id, datos: { ...formulario } });
    toast('Borrador de rectificativa creado');
    emit('close');
  } catch (error) {
    if (error.response?.status === 422) {
      errores.value = error.response.data.errors;

      return;
    }
    notifyError(
      'Error',
      error.response?.data?.mensaje ?? 'No se pudo crear la rectificativa',
    );
  }
}
</script>
<template>
  <div
    class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-end sm:items-center justify-center sm:p-4 z-50"
  >
    <div
      class="bg-white rounded-t-2xl sm:rounded-2xl w-full sm:w-[90%] lg:w-[55%] shadow-2xl max-h-[95vh] flex flex-col"
    >
      <!-- Cabecera -->
      <div
        class="p-6 border-b border-b-slate-100 flex justify-between items-center bg-slate-50 rounded-t-2xl shrink-0"
      >
        <div>
          <h3 class="text-xl font-bold text-slate-800">
            Rectificar factura {{ factura.codigo }}
          </h3>
          <p class="text-sm text-slate-500">{{ factura.cliente?.nombre }}</p>
        </div>
        <button
          @click="emit('close')"
          class="text-slate-400 hover:text-slate-600 text-xl leading-none"
          aria-label="Cerrar modal"
        >
          ✕
        </button>
      </div>

      <div class="overflow-y-auto flex-1">
        <form @submit.prevent="guardar" class="p-6 space-y-4">
          <div class="grid grid-cols-12 gap-4">
            <!-- Motivo -->
            <div class="col-span-12 lg:col-span-6">
              <label class="block text-sm font-medium text-slate-700 mb-1"
                >Motivo</label
              >
              <select
                v-model="formulario.motivo_codigo"
                required
                class="focus:ring-purple-500"
              >
                <option value="" disabled>Selecciona un motivo...</option>
                <option
                  v-for="(texto, clave) in MOTIVOS_RECTIFICACION"
                  :key="clave"
                  :value="clave"
                >
                  {{ texto }}
                </option>
              </select>
              <InputError class="mt-1" :message="errores.motivo_codigo?.[0]" />
            </div>

            <!-- Método -->
            <div class="col-span-12 lg:col-span-6">
              <label>Cómo se presenta</label>
              <select
                v-model="formulario.metodo_rectificacion"
                class="focus:ring-purple-500"
              >
                <option value="sustitucion">
                  Sustitución (muestra los importes correctos)
                </option>
                <option value="diferencias">
                  Diferencias (muestra sólo el cambio)
                </option>
              </select>
              <InputError
                class="mt-1"
                :message="errores.metodo_rectificacion?.[0]"
              />
            </div>

            <!-- Texto del motivo: solo si el motivo es "otro" -->
            <div v-if="pideTexto" class="col-span-12">
              <label>Explica el motivo</label>
              <input
                type="text"
                v-model="formulario.motivo_texto"
                maxlength="255"
                required
                class="focus:ring-purple-500"
              />
              <InputError class="mt-1" :message="errores.motivo_texto?.[0]" />
            </div>

            <!-- Concepto -->
            <div class="col-span-12">
              <label>Concepto</label>
              <textarea
                v-model="formulario.concepto"
                required
                maxlength="500"
                rows="2"
                class="focus:ring-purple-500 resize-none"
              ></textarea>
              <InputError class="mt-1" :message="errores.concepto?.[0]" />
            </div>

            <!-- Base imponible correcta -->
            <div class="col-span-12 lg:col-span-6">
              <label>Base imponible correcta</label>
              <input
                type="number"
                v-model="formulario.subtotal"
                step="0.01"
                min="0"
                required
                class="font-mono font-bold"
              />
              <InputError class="mt-1" :message="errores.subtotal?.[0]" />
              <p class="text-xs text-slate-400 mt-1">
                Antes: {{ formatearEuros(factura.subtotal) }}
              </p>
            </div>

            <!-- IVA -->
            <div class="col-span-6 lg:col-span-3">
              <label>IVA (%)</label>
              <input
                v-model="formulario.iva_porcentaje"
                type="number"
                step="0.01"
                min="0"
                max="100"
                required
                class="focus:ring-purple-500 font-mono"
              />
              <InputError class="mt-1" :message="errores.iva_porcentaje?.[0]" />
            </div>

            <!-- IRPF -->
            <div class="col-span-6 lg:col-span-3">
              <label>IRPF (%)</label>
              <input
                v-model="formulario.irpf_porcentaje"
                type="number"
                step="0.01"
                min="0"
                max="100"
                required
                class="focus:ring-purple-500 font-mono"
              />
              <InputError
                class="mt-1"
                :message="errores.irpf_porcentaje?.[0]"
              />
            </div>
          </div>

          <!-- Resumen -->
          <div
            class="bg-purple-50 p-4 rounded-xl border border-purple-100 space-y-1"
          >
            <div class="flex justify-between text-purple-700">
              <span>Total correcto</span>
              <span class="font-bold">{{ formatearEuros(totalCorrecto) }}</span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-purple-700"
                >Diferencia con lo facturado ({{
                  formatearEuros(factura.monto)
                }})</span
              >
              <span
                :class="diferencia < 0 ? 'text-red-600' : 'text-emerald-600'"
                class="text-2xl font-black"
                >{{ formatearEuros(diferencia) }}</span
              >
            </div>
          </div>

          <!-- Acciones -->
          <div class="pt-2 flex flex-col md:flex-row gap-3">
            <button
              type="button"
              @click="emit('close')"
              class="flex-1 px-4 py-2 border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 transition"
            >
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="isPending"
              class="flex-1 px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-bold shadow-md shadow-purple-100 transition disabled:opacity-50"
            >
              {{ isPending ? 'Creando...' : 'Crear borrador de rectificativa' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

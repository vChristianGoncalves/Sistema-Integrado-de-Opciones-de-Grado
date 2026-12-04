import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { callService } from '@/servicios/servicioConvocatoria'

/** Convocatoria vigente (periodos, fecha límite, si está abierta). Se consulta una vez por sesión de la página. */
export const useCallStore = defineStore('call', () => {
  const info = ref(null)
  const error = ref(null)
  let pending = null

  /** Carga la convocatoria; llamadas repetidas reutilizan la misma petición. */
  function load({ force = false } = {}) {
    if (info.value && !force) return Promise.resolve(info.value)
    if (pending && !force) return pending
    error.value = null
    pending = callService
      .getCurrent()
      .then((data) => {
        info.value = data
        return data
      })
      .catch((e) => {
        error.value = e.message ?? 'No fue posible consultar la convocatoria.'
        throw e
      })
      .finally(() => {
        pending = null
      })
    return pending
  }

  const periods = computed(() => info.value?.periods ?? '')
  const isOpen = computed(() => info.value?.open ?? true)
  const deadlineText = computed(() => info.value?.deadlineText ?? null)
  const note = computed(() => info.value?.note ?? '')

  return { info, error, load, periods, isOpen, deadlineText, note }
})

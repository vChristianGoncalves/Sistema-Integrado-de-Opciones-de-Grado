import http from '@/api/clienteHttp'
import { USE_MOCK_DATA, mockDelay } from './configuracion'
import { CONVOCATORIA } from '@/utilidades/institucion'

/** Fin del día límite en hora de Colombia (igual que el backend: ese día cuenta completo). */
const endOfDeadline = (date) => new Date(`${date}T23:59:59.999-05:00`)

/**
 * Contrato del backend:
 *  GET /convocatoria (pública) -> { title, periods, deadline: 'AAAA-MM-DD' | null, deadlineText, open, note }
 */
export const callService = {
  async getCurrent() {
    if (USE_MOCK_DATA) {
      await mockDelay(150)
      const deadline = CONVOCATORIA.fechaLimite || null
      return {
        title: CONVOCATORIA.titulo,
        periods: CONVOCATORIA.periodos,
        deadline,
        deadlineText: deadline ? CONVOCATORIA.fechaLimiteTexto : null,
        open: !deadline || new Date() <= endOfDeadline(deadline),
        note: CONVOCATORIA.nota,
      }
    }
    const { data } = await http.get('/convocatoria')
    return data.data ?? data
  },
}

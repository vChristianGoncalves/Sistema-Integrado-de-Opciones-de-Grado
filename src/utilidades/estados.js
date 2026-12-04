/** Catálogos de estados → etiqueta y variante visual de EtiquetaEstado. */

export const REQUEST_STATUS = {
  pendiente: { label: 'Preinscrita', variant: 'warning' },
  en_revision: { label: 'En validación', variant: 'warning' },
  devuelta: { label: 'Requiere ajustes', variant: 'info' },
  aprobada: { label: 'Aprobada y asignada', variant: 'success' },
  rechazada: { label: 'No cumple', variant: 'danger' },
}

/** Estados que aún requieren gestión por parte de la coordinación. */
export const OPEN_STATUSES = ['pendiente', 'en_revision']

/**
 * Estados en los que la solicitud sigue vigente (Res. 617/2024, art. 25: una sola opción de grado).
 * Igual que RequestStatus::isActive() en el backend: devuelta y rechazada permiten radicar de nuevo.
 */
export const ACTIVE_STATUSES = ['pendiente', 'en_revision', 'aprobada']

/** Etapas que recorre una solicitud que avanza normalmente (para la línea de progreso del estudiante). */
export const REQUEST_STAGES = [
  { status: 'pendiente', label: 'Preinscrita' },
  { status: 'en_revision', label: 'En validación' },
  { status: 'aprobada', label: 'Aprobada y asignada' },
]

/** Qué significa cada estado para el estudiante y qué debe hacer. */
export const STUDENT_STATUS_GUIDE = {
  pendiente: {
    title: 'Recibimos tu preinscripción',
    detail:
      'La Coordinación de Investigación y Creación consolidará tu información y la remitirá a tu programa para el aval académico y financiero. No tienes que hacer nada por ahora.',
  },
  en_revision: {
    title: 'Tu programa está validando tu solicitud',
    detail:
      'Tu programa académico revisa tu estado académico (aval académico) y el área financiera tu aval financiero. Después la Coordinación asignará tu docente asesor.',
  },
  aprobada: {
    title: '¡Tu opción de grado fue aprobada!',
    detail:
      'Ya tienes docente asesor asignado. Recibirás en tu correo institucional la notificación formal con los formatos y la ruta de tu modalidad.',
  },
  devuelta: {
    title: 'La Coordinación solicitó ajustes',
    detail:
      'Revisa el comentario de la Coordinación y radica una nueva preinscripción con la información corregida.',
  },
  rechazada: {
    title: 'Tu solicitud no cumple los requisitos',
    detail:
      'Revisa el motivo indicado por la Coordinación. Puedes radicar una nueva preinscripción en otra modalidad o participar como asistente de proyecto docente según disponibilidad (art. 28, parágrafo 5).',
  },
}

/** Último comentario de la coordinación en el historial (motivo de devolución o rechazo). */
export const lastComment = (request) => [...(request?.history ?? [])].reverse().find((h) => h.comment)?.comment ?? null

export const REQUIREMENT_STATUS = {
  cumple: { label: 'Cumple', variant: 'success' },
  pendiente: { label: 'Por validar', variant: 'warning' },
  no_cumple: { label: 'No cumple', variant: 'danger' },
}

export const DOCUMENT_STATUS = {
  validado: { label: 'Validado', variant: 'success' },
  pendiente: { label: 'Pendiente', variant: 'warning' },
  rechazado: { label: 'Rechazado', variant: 'danger' },
}

/** Aval académico (programa) y aval financiero (sello financiero). */
export const ENDORSEMENT_STATUS = {
  pendiente: { label: 'Pendiente', variant: 'warning' },
  aprobado: { label: 'Aprobado', variant: 'success' },
  no_aprobado: { label: 'No aprobado', variant: 'danger' },
}

export const STATUS_CATALOGS = {
  request: REQUEST_STATUS,
  requirement: REQUIREMENT_STATUS,
  document: DOCUMENT_STATUS,
  endorsement: ENDORSEMENT_STATUS,
}

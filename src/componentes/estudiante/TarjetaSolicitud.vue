<script setup>
import { computed } from 'vue'
import { Check, FileText, History, ClipboardCheck, UserCheck, MessageSquareWarning, Info } from 'lucide-vue-next'
import EtiquetaEstado from '@/componentes/comun/EtiquetaEstado.vue'
import { REQUEST_STAGES, STUDENT_STATUS_GUIDE, ACTIVE_STATUSES, lastComment } from '@/utilidades/estados'
import { formatDate, formatDateTime, formatBytes } from '@/utilidades/formato'

/**
 * Estado de una solicitud, visto por el estudiante: qué significa, en qué etapa va,
 * avales, docente asesor, datos enviados, requisitos, soportes e historial.
 */
const props = defineProps({
  request: { type: Object, required: true },
})

const guide = computed(() => STUDENT_STATUS_GUIDE[props.request.status] ?? null)
const isActive = computed(() => ACTIVE_STATUSES.includes(props.request.status))
const stageIndex = computed(() => REQUEST_STAGES.findIndex((s) => s.status === props.request.status))
const comment = computed(() => (isActive.value ? null : lastComment(props.request)))

const guideTone = computed(
  () =>
    ({
      aprobada: 'border-emerald-200 bg-emerald-50 text-emerald-900',
      devuelta: 'border-sky-200 bg-sky-50 text-sky-900',
      rechazada: 'border-rose-200 bg-rose-50 text-rose-900',
    })[props.request.status] ?? 'border-amber-200 bg-amber-50 text-amber-900',
)
</script>

<template>
  <article class="card overflow-hidden">
    <!-- Encabezado -->
    <header class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
      <div class="min-w-0">
        <p class="font-mono text-xs font-semibold text-muted">{{ request.radicado }} · Periodo {{ request.period }}</p>
        <h2 class="mt-1 text-lg font-bold leading-snug text-ink">{{ request.modalityName }}</h2>
        <p class="mt-1 text-xs text-muted">Radicada el {{ formatDateTime(request.submittedAt) }}</p>
      </div>
      <EtiquetaEstado :status="request.status" class="self-start" />
    </header>

    <div class="space-y-6 px-5 py-6 sm:px-6">
      <!-- Qué significa el estado -->
      <div v-if="guide" :class="['rounded-xl border p-4 text-sm', guideTone]" role="status">
        <p class="flex items-center gap-2 font-semibold"><Info class="h-4 w-4 shrink-0" /> {{ guide.title }}</p>
        <p class="mt-1 leading-relaxed opacity-90">{{ guide.detail }}</p>
        <div v-if="comment" class="mt-3 flex items-start gap-2 rounded-lg bg-white/70 p-3 text-slate-700">
          <MessageSquareWarning class="mt-0.5 h-4 w-4 shrink-0 text-slate-500" />
          <p><span class="font-semibold text-ink">Comentario de la Coordinación:</span> “{{ comment }}”</p>
        </div>
      </div>

      <!-- Etapas -->
      <ol v-if="stageIndex >= 0" class="grid grid-cols-3 gap-2" aria-label="Etapas de la solicitud">
        <li v-for="(stage, i) in REQUEST_STAGES" :key="stage.status" class="flex flex-col items-center text-center">
          <div class="flex w-full items-center">
            <span :class="['h-0.5 flex-1', i === 0 ? 'bg-transparent' : i <= stageIndex ? 'bg-brand-400' : 'bg-slate-200']" />
            <span
              :class="[
                'grid h-8 w-8 shrink-0 place-items-center rounded-full text-xs font-bold',
                i < stageIndex || (i === stageIndex && request.status === 'aprobada')
                  ? 'bg-brand-400 text-ink'
                  : i === stageIndex
                    ? 'bg-ink text-white ring-4 ring-brand-100'
                    : 'bg-slate-100 text-slate-400',
              ]"
              :aria-current="i === stageIndex ? 'step' : undefined"
            >
              <Check v-if="i < stageIndex || (i === stageIndex && request.status === 'aprobada')" class="h-4 w-4" />
              <template v-else>{{ i + 1 }}</template>
            </span>
            <span :class="['h-0.5 flex-1', i === REQUEST_STAGES.length - 1 ? 'bg-transparent' : i < stageIndex ? 'bg-brand-400' : 'bg-slate-200']" />
          </div>
          <span :class="['mt-2 text-xs', i === stageIndex ? 'font-semibold text-ink' : 'text-muted']">{{ stage.label }}</span>
        </li>
      </ol>

      <!-- Validación y asignación -->
      <section>
        <h3 class="mb-3 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-500">
          <UserCheck class="h-3.5 w-3.5" /> Validación y asignación
        </h3>
        <dl class="grid gap-3 rounded-xl border border-slate-200 p-4 text-sm sm:grid-cols-2">
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted">Aval académico</dt>
            <dd><EtiquetaEstado :status="request.academicEndorsement" kind="endorsement" size="sm" /></dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted">Aval financiero</dt>
            <dd><EtiquetaEstado :status="request.financialEndorsement" kind="endorsement" size="sm" /></dd>
          </div>
          <div class="sm:col-span-2 border-t border-slate-100 pt-3">
            <dt class="text-xs text-muted">Docente asesor</dt>
            <dd class="font-medium text-ink">{{ request.advisor || 'Aún sin asignar' }}</dd>
          </div>
          <div v-if="request.course">
            <dt class="text-xs text-muted">Asignatura</dt>
            <dd class="font-medium text-ink">{{ request.course }}</dd>
          </div>
          <div v-if="request.nrc">
            <dt class="text-xs text-muted">NRC</dt>
            <dd class="font-medium text-ink">{{ request.nrc }}</dd>
          </div>
        </dl>
      </section>

      <!-- Datos enviados -->
      <section v-if="request.details?.length || request.observations">
        <h3 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Datos que enviaste</h3>
        <dl class="space-y-3 rounded-xl bg-slate-50 p-4 text-sm">
          <div v-for="d in request.details" :key="d.key">
            <dt class="text-xs text-muted">{{ d.label }}</dt>
            <dd class="whitespace-pre-line font-medium text-ink">{{ d.value }}</dd>
          </div>
          <div v-if="request.observations" class="border-t border-slate-200 pt-3">
            <dt class="text-xs text-muted">Tus observaciones</dt>
            <dd class="whitespace-pre-line text-slate-700">{{ request.observations }}</dd>
          </div>
        </dl>
      </section>

      <!-- Requisitos -->
      <section v-if="request.requirements?.length">
        <h3 class="mb-3 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-500">
          <ClipboardCheck class="h-3.5 w-3.5" /> Requisitos
        </h3>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
          <li v-for="r in request.requirements" :key="r.id" class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
            <div class="min-w-0">
              <p class="font-medium text-ink">{{ r.name }}</p>
              <p v-if="r.expected" class="text-xs text-muted">Exigido: {{ r.expected }}</p>
            </div>
            <EtiquetaEstado :status="r.status" kind="requirement" size="sm" />
          </li>
        </ul>
      </section>

      <!-- Soportes -->
      <section v-if="request.documents?.length">
        <h3 class="mb-3 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-500">
          <FileText class="h-3.5 w-3.5" /> Soportes enviados
        </h3>
        <ul class="space-y-2">
          <li v-for="doc in request.documents" :key="doc.key + doc.fileName" class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2.5">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500"><FileText class="h-4 w-4" /></span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium text-ink">{{ doc.label }}</p>
              <p class="truncate text-xs text-muted">{{ doc.fileName }} · {{ formatBytes(doc.size) }}</p>
            </div>
            <EtiquetaEstado :status="doc.status" kind="document" size="sm" />
          </li>
        </ul>
      </section>

      <!-- Historial -->
      <section v-if="request.history?.length">
        <h3 class="mb-3 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-500">
          <History class="h-3.5 w-3.5" /> Historial
        </h3>
        <ol class="relative space-y-5 border-l border-slate-200 pl-5">
          <li v-for="(h, i) in [...request.history].reverse()" :key="i" class="relative">
            <span :class="['absolute -left-[26px] top-1 h-3 w-3 rounded-full ring-4 ring-white', i === 0 ? 'bg-brand-400' : 'bg-slate-300']" />
            <p class="text-sm font-semibold text-ink">{{ h.action }}</p>
            <p class="text-xs text-muted">{{ h.by }} · {{ formatDate(h.date) }}</p>
            <p v-if="h.comment" class="mt-1.5 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">“{{ h.comment }}”</p>
          </li>
        </ol>
      </section>
    </div>
  </article>
</template>

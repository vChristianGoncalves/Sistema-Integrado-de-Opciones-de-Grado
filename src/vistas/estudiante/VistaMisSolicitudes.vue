<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { AlertTriangle, RotateCcw, RefreshCw, FilePlus2, Inbox } from 'lucide-vue-next'
import BotonBase from '@/componentes/comun/BotonBase.vue'
import TarjetaSolicitud from '@/componentes/estudiante/TarjetaSolicitud.vue'
import TarjetaAyuda from '@/componentes/estudiante/TarjetaAyuda.vue'
import RutaProceso from '@/componentes/estudiante/RutaProceso.vue'
import { useInscriptionStore } from '@/estado/estadoInscripcion'
import { INSTITUCION } from '@/utilidades/institucion'

const store = useInscriptionStore()
const router = useRouter()

/** Paso de la ruta del proceso según el estado de la solicitud vigente. */
const ROUTE_STEP = { pendiente: 4, en_revision: 4, aprobada: 6 }

onMounted(() => {
  // Al volver a esta página se consulta de nuevo: la coordinación pudo haber cambiado el estado.
  if (!store.initialized) store.init()
  else store.loadMyRequests()
})

const goToInscription = () => router.push({ name: 'student-inscription' })
</script>

<template>
  <div>
    <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ INSTITUCION.coordinacion }}</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Mis solicitudes</h1>
        <p class="mt-2 max-w-3xl text-sm text-muted">Consulta el estado de tu preinscripción, los avales, tu docente asesor y los comentarios de la Coordinación.</p>
      </div>
      <BotonBase
        v-if="store.initialized"
        variant="secondary"
        size="sm"
        :icon="RefreshCw"
        :loading="store.loadingRequests"
        @click="store.loadMyRequests()"
      >
        Actualizar
      </BotonBase>
    </div>

    <!-- Carga -->
    <div v-if="store.loading" class="grid gap-6 lg:grid-cols-3">
      <div class="card h-96 animate-pulse bg-slate-50 lg:col-span-2" />
      <div class="card h-80 animate-pulse bg-slate-50" />
    </div>

    <!-- Error de carga -->
    <div v-else-if="store.loadError" class="card flex flex-col items-center p-10 text-center">
      <span class="grid h-12 w-12 place-items-center rounded-full bg-rose-50 text-rose-500"><AlertTriangle class="h-6 w-6" /></span>
      <p class="mt-4 font-semibold">No pudimos cargar tu información</p>
      <p class="mt-1 text-sm text-muted">{{ store.loadError }}</p>
      <BotonBase class="mt-6" variant="secondary" :icon="RotateCcw" @click="store.init()">Reintentar</BotonBase>
    </div>

    <div v-else class="grid items-start gap-6 lg:grid-cols-3">
      <div class="space-y-6 lg:col-span-2">
        <div v-if="store.requestsError" class="flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert">
          <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" /> {{ store.requestsError }}
        </div>

        <!-- Sin solicitudes -->
        <div v-if="!store.sortedRequests.length" class="card flex flex-col items-center p-10 text-center">
          <span class="grid h-12 w-12 place-items-center rounded-full bg-slate-100 text-slate-500"><Inbox class="h-6 w-6" /></span>
          <p class="mt-4 font-semibold">Aún no has radicado ninguna preinscripción</p>
          <p class="mt-1 max-w-md text-sm text-muted">Elige tu modalidad de opción de grado y radica tu preinscripción antes de la fecha límite de la convocatoria.</p>
          <BotonBase class="mt-6" :icon="FilePlus2" @click="goToInscription">Ir a la inscripción</BotonBase>
        </div>

        <template v-else>
          <TarjetaSolicitud v-for="r in store.sortedRequests" :key="r.id" :request="r" />

          <div v-if="!store.activeRequest" class="card flex flex-col items-start gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-muted">No tienes una solicitud vigente. Puedes radicar una nueva preinscripción.</p>
            <BotonBase :icon="FilePlus2" @click="goToInscription">Nueva preinscripción</BotonBase>
          </div>
        </template>
      </div>

      <aside class="space-y-6 lg:sticky lg:top-24">
        <TarjetaAyuda />
        <RutaProceso :current="ROUTE_STEP[store.activeRequest?.status] ?? 2" />
      </aside>
    </div>
  </div>
</template>

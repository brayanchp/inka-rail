<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility } from '@/shared/acl/ability'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RequestError from '@/shared/components/RequestError.vue'
import CrestImage from '../components/CrestImage.vue'
import FreshnessNotice from '../components/FreshnessNotice.vue'
import { footballApi } from '../api/footballApi'
import { formatDate, type Competition, type Freshness } from '../types'

const { can } = useAbility<AppAbility>()

const competitions = ref<Competition[]>([])
const meta = ref<Freshness | null>(null)
const loading = ref(true)
const error = ref<unknown>(null)
const search = ref('')

const filtered = computed(() => {
  const term = search.value.trim().toLowerCase()
  if (!term) return competitions.value
  return competitions.value.filter((c) =>
    [c.name, c.code, c.area.name].some((value) => value?.toLowerCase().includes(term)),
  )
})

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await footballApi.competitions()
    competitions.value = result.data
    meta.value = result.meta
  } catch (e) {
    error.value = e
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <PageHeader
    title="Competiciones"
    subtitle="Ligas disponibles en football-data.org. Al abrir una se importan sus equipos y jugadores."
  />

  <div v-if="meta" class="mb-3"><FreshnessNotice :meta="meta" /></div>
  <RequestError v-if="error" :error="error" class="mb-3" @retry="load" />

  <LoadingState v-if="loading" text="Cargando competiciones..." />

  <template v-else-if="competitions.length">
    <div class="mb-4 search-box">
      <input
        v-model="search"
        type="search"
        class="form-control form-control-solid"
        placeholder="Buscar por nombre, código o país"
        aria-label="Buscar competiciones"
      />
    </div>

    <div v-if="filtered.length" class="row g-4">
      <div v-for="competition in filtered" :key="competition.id" class="col-sm-6 col-xl-4">
        <article class="app-card h-100 d-flex flex-column competition-card">
          <div class="app-card-body flex-grow-1">
            <div class="d-flex align-items-start gap-3 mb-3">
              <CrestImage :src="competition.emblem" :alt="competition.name" :size="52" />
              <div class="min-w-0">
                <h2 class="fs-6 fw-bolder mb-1 competition-name">
                  {{ competition.name }}
                </h2>
                <div class="d-flex align-items-center gap-1 small text-gray-500">
                  <img
                    v-if="competition.area.flag"
                    :src="competition.area.flag"
                    alt=""
                    width="16"
                    height="12"
                    class="flag"
                  />
                  {{ competition.area.name }}
                </div>
              </div>
              <span v-if="competition.code" class="badge badge-light-secondary ms-auto">{{
                competition.code
              }}</span>
            </div>

            <div class="small text-gray-600 mb-2">
              <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
              Temporada {{ formatDate(competition.season.start) }} –
              {{ formatDate(competition.season.end) }}
            </div>

            <span v-if="competition.imported_at" class="badge badge-light-success">
              <i class="bi bi-check2 me-1" aria-hidden="true"></i>
              Importada · {{ competition.teams_count }} equipos
            </span>
            <span v-else class="badge badge-light-secondary">Sin importar</span>
          </div>

          <div class="px-4 pb-4">
            <RouterLink
              v-if="can('import', 'competitions')"
              :to="{
                name: 'competition-detail',
                params: { code: competition.code ?? competition.id },
              }"
              class="btn btn-sm w-100"
              :class="competition.imported_at ? 'btn-light' : 'btn-primary'"
            >
              <i
                class="bi me-1"
                :class="competition.imported_at ? 'bi-eye' : 'bi-cloud-download'"
                aria-hidden="true"
              ></i>
              {{ competition.imported_at ? 'Ver equipos' : 'Importar equipos' }}
            </RouterLink>
            <RouterLink
              v-else-if="competition.imported_at && can('view', 'teams')"
              :to="{ name: 'teams', query: { competition: competition.id } }"
              class="btn btn-sm btn-light w-100"
            >
              <i class="bi bi-eye me-1" aria-hidden="true"></i> Ver equipos
            </RouterLink>
            <div v-else class="small text-gray-500 text-center">
              Aún no importada. Pide a un administrador que la importe.
            </div>
          </div>
        </article>
      </div>
    </div>

    <div v-else class="app-card">
      <EmptyState icon="bi-search" title="Sin resultados" text="Prueba con otro nombre o país." />
    </div>
  </template>

  <div v-else-if="!error" class="app-card">
    <EmptyState icon="bi-trophy" title="No hay competiciones disponibles" />
  </div>
</template>

<style scoped>
.search-box {
  max-width: 360px;
}

.flag {
  object-fit: cover;
  border-radius: 2px;
}

.min-w-0 {
  min-width: 0;
}

.competition-name {
  line-height: 1.35;
  overflow-wrap: anywhere;
}
</style>

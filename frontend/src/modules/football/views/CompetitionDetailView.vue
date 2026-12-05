<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RequestError from '@/shared/components/RequestError.vue'
import CrestImage from '../components/CrestImage.vue'
import FreshnessNotice from '../components/FreshnessNotice.vue'
import { footballApi } from '../api/footballApi'
import { formatDate, type Competition, type Freshness } from '../types'

const props = defineProps<{ code: string }>()

const competition = ref<Competition | null>(null)
const meta = ref<Freshness | null>(null)
const loading = ref(true)
const error = ref<unknown>(null)
const search = ref('')

const teams = computed(() => {
  const term = search.value.trim().toLowerCase()
  const list = competition.value?.teams ?? []
  return term ? list.filter((t) => t.name.toLowerCase().includes(term)) : list
})

const totalPlayers = computed(() =>
  (competition.value?.teams ?? []).reduce((sum, t) => sum + (t.players_count ?? 0), 0),
)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await footballApi.competition(props.code)
    competition.value = result.data
    meta.value = result.meta
  } catch (e) {
    error.value = e
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => props.code, load)
</script>

<template>
  <PageHeader :title="competition?.name ?? 'Competición'" subtitle="Equipos de la competición">
    <template #actions>
      <RouterLink :to="{ name: 'competitions' }" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Competiciones
      </RouterLink>
    </template>
  </PageHeader>

  <LoadingState
    v-if="loading"
    text="Cargando la competición. Si es la primera vez, se importan sus equipos y jugadores..."
  />

  <RequestError v-else-if="error" :error="error" @retry="load" />

  <template v-else-if="competition">
    <section class="app-card mb-4">
      <div class="app-card-body d-flex flex-wrap align-items-center gap-4">
        <CrestImage :src="competition.emblem" :alt="competition.name" :size="72" />
        <div class="flex-grow-1">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h2 class="fs-4 fw-bolder mb-0">{{ competition.name }}</h2>
            <span v-if="competition.code" class="badge badge-light-secondary">{{
              competition.code
            }}</span>
          </div>
          <div class="text-gray-600 fw-semibold">
            {{ competition.area.name }} · Temporada {{ formatDate(competition.season.start) }} –
            {{ formatDate(competition.season.end) }}
          </div>
          <div v-if="meta" class="mt-2"><FreshnessNotice :meta="meta" /></div>
        </div>
        <div class="d-flex gap-4 text-center">
          <div>
            <div class="fs-3 fw-bolder text-dark">{{ competition.teams?.length ?? 0 }}</div>
            <div class="small text-gray-500">Equipos</div>
          </div>
          <div>
            <div class="fs-3 fw-bolder text-dark">{{ totalPlayers }}</div>
            <div class="small text-gray-500">Jugadores</div>
          </div>
        </div>
      </div>
    </section>

    <div class="mb-4 search-box">
      <input
        v-model="search"
        type="search"
        class="form-control form-control-solid"
        placeholder="Buscar equipo"
        aria-label="Buscar equipo"
      />
    </div>

    <div v-if="teams.length" class="row g-3">
      <div v-for="team in teams" :key="team.id" class="col-sm-6 col-lg-4 col-xxl-3">
        <RouterLink
          :to="{ name: 'team-detail', params: { id: team.id } }"
          class="app-card team-card d-flex align-items-center gap-3 p-3 text-decoration-none h-100"
        >
          <CrestImage :src="team.crest" :alt="team.name" :size="44" />
          <div class="min-w-0">
            <div class="fw-bold text-gray-800 text-truncate">{{ team.name }}</div>
            <div class="small text-gray-500">
              {{ team.players_count ?? 0 }} jugadores<template v-if="team.venue">
                · {{ team.venue }}</template
              >
            </div>
          </div>
        </RouterLink>
      </div>
    </div>
    <div v-else class="app-card">
      <EmptyState icon="bi-shield" title="No hay equipos que coincidan" />
    </div>
  </template>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.search-box {
  max-width: 360px;
}

.min-w-0 {
  min-width: 0;
}

.team-card {
  transition:
    box-shadow 0.15s ease,
    transform 0.15s ease;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1.25rem rgba($gray-900, 0.08);
  }
}
</style>

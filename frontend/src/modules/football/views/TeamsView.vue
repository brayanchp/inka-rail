<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility } from '@/shared/acl/ability'
import type { PaginationMeta } from '@/shared/api/types'
import { useDebouncedRef } from '@/shared/composables/useDebouncedRef'
import AppPagination from '@/shared/components/AppPagination.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RequestError from '@/shared/components/RequestError.vue'
import CrestImage from '../components/CrestImage.vue'
import { footballApi } from '../api/footballApi'
import type { Competition, Team, TeamFilters } from '../types'

const route = useRoute()
const { can } = useAbility<AppAbility>()

const teams = ref<Team[]>([])
const meta = ref<PaginationMeta | null>(null)
const competitions = ref<Competition[]>([])
const loading = ref(true)
const error = ref<unknown>(null)

const search = useDebouncedRef('')
const initialCompetition = Number(route.query.competition) || undefined
const filters = reactive<Pick<TeamFilters, 'competition' | 'page'>>({
  page: 1,
  competition: initialCompetition,
})

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await footballApi.teams({
      ...filters,
      search: search.value || undefined,
      per_page: 15,
    })
    teams.value = result.data
    meta.value = result.meta
  } catch (e) {
    error.value = e
  } finally {
    loading.value = false
  }
}

watch(search, () => {
  filters.page = 1
  void load()
})

watch(
  () => filters.competition,
  () => {
    filters.page = 1
    void load()
  },
)

function goToPage(page: number): void {
  filters.page = page
  void load()
}

onMounted(() => {
  // Only imported competitions can have stored teams.
  if (can('view', 'competitions')) {
    footballApi
      .competitions()
      .then((r) => (competitions.value = r.data.filter((c) => c.imported_at)))
      .catch(() => (competitions.value = []))
  }
  void load()
})
</script>

<template>
  <PageHeader title="Equipos" subtitle="Equipos guardados de las competiciones importadas" />

  <section class="app-card">
    <div class="app-card-header">
      <input
        v-model="search"
        type="search"
        class="form-control form-control-solid search-box"
        placeholder="Buscar por nombre o sigla"
        aria-label="Buscar equipos"
      />
      <select
        v-if="competitions.length"
        v-model="filters.competition"
        class="form-select form-select-solid w-auto"
        aria-label="Filtrar por competición"
      >
        <option :value="undefined">Todas las competiciones</option>
        <option v-for="c in competitions" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>

    <div class="app-card-body">
      <RequestError v-if="error" :error="error" class="mb-3" @retry="load" />

      <LoadingState v-if="loading && !teams.length" text="Cargando equipos..." />

      <EmptyState
        v-else-if="!loading && !error && !teams.length"
        icon="bi-shield"
        title="No hay equipos guardados"
        text="Los equipos aparecen aquí cuando se importa una competición."
      >
        <RouterLink
          v-if="can('view', 'competitions')"
          :to="{ name: 'competitions' }"
          class="btn btn-primary"
          >Ir a competiciones</RouterLink
        >
      </EmptyState>

      <div v-else-if="teams.length" class="table-responsive" :class="{ 'opacity-50': loading }">
        <table class="table app-table">
          <thead>
            <tr>
              <th>Equipo</th>
              <th class="d-none d-md-table-cell">Competiciones</th>
              <th class="d-none d-lg-table-cell">Estadio</th>
              <th class="d-none d-sm-table-cell text-center">Fundado</th>
              <th class="text-center">Jugadores</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="team in teams" :key="team.id">
              <td>
                <RouterLink
                  :to="{ name: 'team-detail', params: { id: team.id } }"
                  class="d-flex align-items-center gap-3 text-decoration-none"
                >
                  <CrestImage :src="team.crest" :alt="team.name" :size="36" />
                  <div class="lh-sm">
                    <div class="fw-bold text-gray-800">{{ team.name }}</div>
                    <div class="small text-gray-500">{{ team.tla }} · {{ team.area }}</div>
                  </div>
                </RouterLink>
              </td>
              <td class="d-none d-md-table-cell">
                <span
                  v-for="c in team.competitions"
                  :key="c.id"
                  class="badge badge-light-primary me-1"
                  :title="c.name"
                  >{{ c.code ?? c.name }}</span
                >
              </td>
              <td class="d-none d-lg-table-cell">{{ team.venue ?? '—' }}</td>
              <td class="d-none d-sm-table-cell text-center">{{ team.founded ?? '—' }}</td>
              <td class="text-center">{{ team.players_count ?? 0 }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <AppPagination v-if="meta" :meta="meta" :disabled="loading" @change="goToPage" />
    </div>
  </section>
</template>

<style scoped>
.search-box {
  max-width: 320px;
}
</style>

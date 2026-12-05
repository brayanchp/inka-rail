<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import type { PaginationMeta } from '@/shared/api/types'
import { useDebouncedRef } from '@/shared/composables/useDebouncedRef'
import AppPagination from '@/shared/components/AppPagination.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RequestError from '@/shared/components/RequestError.vue'
import PlayersTable from '../components/PlayersTable.vue'
import { footballApi } from '../api/footballApi'
import { POSITION_FILTERS, positionLabel, type Player, type PlayerFilters } from '../types'

const players = ref<Player[]>([])
const meta = ref<PaginationMeta | null>(null)
const loading = ref(true)
const error = ref<unknown>(null)

const search = useDebouncedRef('')
const filters = reactive<Pick<PlayerFilters, 'position' | 'page'>>({ page: 1 })

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await footballApi.players({
      ...filters,
      search: search.value || undefined,
      per_page: 20,
    })
    players.value = result.data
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
  () => filters.position,
  () => {
    filters.page = 1
    void load()
  },
)

function goToPage(page: number): void {
  filters.page = page
  void load()
}

onMounted(load)
</script>

<template>
  <PageHeader title="Jugadores" subtitle="Jugadores guardados de las competiciones importadas" />

  <section class="app-card">
    <div class="app-card-header">
      <input
        v-model="search"
        type="search"
        class="form-control form-control-solid search-box"
        placeholder="Buscar jugador"
        aria-label="Buscar jugadores"
      />
      <select
        v-model="filters.position"
        class="form-select form-select-solid w-auto"
        aria-label="Filtrar por posición"
      >
        <option :value="undefined">Todas las posiciones</option>
        <option v-for="p in POSITION_FILTERS" :key="p" :value="p">{{ positionLabel(p) }}</option>
      </select>
    </div>

    <div class="app-card-body">
      <RequestError v-if="error" :error="error" class="mb-3" @retry="load" />

      <LoadingState v-if="loading && !players.length" text="Cargando jugadores..." />

      <EmptyState
        v-else-if="!loading && !error && !players.length"
        icon="bi-person"
        title="No hay jugadores que coincidan"
        text="Cambia la búsqueda o importa una competición para ver sus jugadores."
      />

      <div v-else-if="players.length" :class="{ 'opacity-50': loading }">
        <PlayersTable :players="players" show-team />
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

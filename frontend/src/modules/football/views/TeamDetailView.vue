<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RequestError from '@/shared/components/RequestError.vue'
import CrestImage from '../components/CrestImage.vue'
import PlayersTable from '../components/PlayersTable.vue'
import { footballApi } from '../api/footballApi'
import { positionGroup, type Team } from '../types'

const props = defineProps<{ id: string }>()

const team = ref<Team | null>(null)
const loading = ref(true)
const error = ref<unknown>(null)

/** Goalkeepers first, then defence, midfield and attack; shirt number inside each group. */
const players = computed(() =>
  [...(team.value?.players ?? [])].sort(
    (a, b) =>
      positionGroup(a.position) - positionGroup(b.position) ||
      (a.shirt_number ?? 99) - (b.shirt_number ?? 99),
  ),
)

const facts = computed(() => {
  const t = team.value
  if (!t) return []
  return [
    { icon: 'bi-geo-alt', label: 'País', value: t.area },
    { icon: 'bi-calendar-event', label: 'Fundado', value: t.founded },
    { icon: 'bi-house', label: 'Estadio', value: t.venue },
    { icon: 'bi-palette', label: 'Colores', value: t.club_colors },
    { icon: 'bi-envelope', label: 'Dirección', value: t.address },
  ].filter((f) => f.value)
})

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    team.value = await footballApi.team(Number(props.id))
  } catch (e) {
    error.value = e
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => props.id, load)
</script>

<template>
  <PageHeader :title="team?.name ?? 'Equipo'" subtitle="Ficha del equipo y su plantel">
    <template #actions>
      <RouterLink :to="{ name: 'teams' }" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Equipos
      </RouterLink>
    </template>
  </PageHeader>

  <LoadingState v-if="loading" text="Cargando equipo..." />

  <template v-else-if="error">
    <div class="app-card">
      <EmptyState
        v-if="(error as { status?: number }).status === 404"
        icon="bi-shield-x"
        title="Este equipo no está guardado"
        text="Puede que su competición todavía no se haya importado."
      >
        <RouterLink :to="{ name: 'teams' }" class="btn btn-primary"
          >Ver equipos guardados</RouterLink
        >
      </EmptyState>
      <div v-else class="app-card-body"><RequestError :error="error" @retry="load" /></div>
    </div>
  </template>

  <template v-else-if="team">
    <div class="row g-4">
      <div class="col-lg-4 col-xxl-3">
        <section class="app-card">
          <div class="app-card-body text-center">
            <CrestImage :src="team.crest" :alt="team.name" :size="96" class="mb-3" />
            <h2 class="fs-4 fw-bolder mb-1">{{ team.name }}</h2>
            <div class="text-gray-500 fw-semibold mb-3">{{ team.short_name }} · {{ team.tla }}</div>
            <div class="d-flex flex-wrap justify-content-center gap-1">
              <span v-for="c in team.competitions" :key="c.id" class="badge badge-light-primary">{{
                c.name
              }}</span>
            </div>
          </div>
          <ul class="list-unstyled border-top mb-0 app-card-body">
            <li v-for="fact in facts" :key="fact.label" class="d-flex gap-3 mb-3">
              <i class="bi text-gray-500" :class="fact.icon" aria-hidden="true"></i>
              <div>
                <div class="small text-gray-500">{{ fact.label }}</div>
                <div class="fw-semibold text-gray-800">{{ fact.value }}</div>
              </div>
            </li>
            <li v-if="team.website" class="d-flex gap-3">
              <i class="bi bi-globe text-gray-500" aria-hidden="true"></i>
              <a
                :href="team.website"
                target="_blank"
                rel="noopener noreferrer"
                class="fw-semibold text-break"
                >{{ team.website }}</a
              >
            </li>
          </ul>
        </section>
      </div>

      <div class="col-lg-8 col-xxl-9">
        <section class="app-card">
          <div class="app-card-header">
            <h3 class="fs-5 fw-bolder mb-0">Plantel</h3>
            <span class="badge badge-light-secondary">{{ players.length }} jugadores</span>
          </div>
          <div class="app-card-body">
            <PlayersTable v-if="players.length" :players="players" />
            <EmptyState v-else icon="bi-people" title="Sin jugadores guardados" />
          </div>
        </section>
      </div>
    </div>
  </template>
</template>

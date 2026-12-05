<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import CrestImage from './CrestImage.vue'
import { ageFrom, positionLabel, type Player } from '../types'

/** Players table shared by the players list and the team detail. */
const props = withDefaults(defineProps<{ players: Player[]; showTeam?: boolean }>(), {
  showTeam: false,
})

const anyPending = computed(() =>
  props.players.some((p) => p.details_pending && p.shirt_number === null),
)
</script>

<template>
  <div>
    <div v-if="anyPending" class="small text-gray-500 mb-2">
      <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>
      Los dorsales se completan en segundo plano para respetar el límite de football-data.org.
    </div>
    <div class="table-responsive">
      <table class="table app-table">
        <thead>
          <tr>
            <th class="text-center shirt-col">#</th>
            <th>Jugador</th>
            <th>Posición</th>
            <th v-if="showTeam">Equipo</th>
            <th class="d-none d-md-table-cell">Nacionalidad</th>
            <th class="d-none d-sm-table-cell text-center">Edad</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="player in players" :key="player.id">
            <td class="text-center">
              <span v-if="player.shirt_number !== null" class="shirt">{{
                player.shirt_number
              }}</span>
              <span
                v-else
                class="text-gray-500"
                :title="player.details_pending ? 'Sincronizando' : 'Sin dorsal'"
                >—</span
              >
            </td>
            <td class="fw-bold text-gray-800">{{ player.name }}</td>
            <td>
              <span class="badge badge-light-info">{{ positionLabel(player.position) }}</span>
            </td>
            <td v-if="showTeam">
              <RouterLink
                v-if="player.team"
                :to="{ name: 'team-detail', params: { id: player.team.id } }"
                class="d-flex align-items-center gap-2 text-decoration-none text-gray-700"
              >
                <CrestImage :src="player.team.crest" :alt="player.team.name" :size="22" />
                <span class="text-truncate">{{ player.team.short_name ?? player.team.name }}</span>
              </RouterLink>
              <span v-else class="text-gray-500">Sin club</span>
            </td>
            <td class="d-none d-md-table-cell">{{ player.nationality ?? '—' }}</td>
            <td class="d-none d-sm-table-cell text-center">
              {{ ageFrom(player.date_of_birth) ?? '—' }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.shirt-col {
  width: 3.5rem;
}

.shirt {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 2rem;
  height: 2rem;
  padding: 0 0.4rem;
  border-radius: $border-radius;
  background: $gray-100;
  color: $gray-800;
  font-weight: 700;
}
</style>

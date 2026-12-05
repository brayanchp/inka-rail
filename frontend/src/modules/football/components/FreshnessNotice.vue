<script setup lang="ts">
import { computed } from 'vue'
import AppAlert from '@/shared/components/AppAlert.vue'
import { formatDateTime, type Freshness } from '../types'

const props = defineProps<{ meta: Freshness }>()

const reason = computed(() =>
  props.meta.warning === 'external_rate_limit_exceeded'
    ? 'se alcanzó el límite de consultas a football-data.org'
    : 'football-data.org no está disponible',
)
</script>

<template>
  <AppAlert v-if="meta.stale" variant="warning">
    Ahora mismo {{ reason }}. Mostramos los datos guardados el
    <strong>{{ formatDateTime(meta.synced_at) }}</strong
    >.
  </AppAlert>
  <div v-else class="small text-gray-500 fw-semibold d-flex align-items-center gap-1">
    <i
      class="bi"
      :class="meta.source === 'football-data' ? 'bi-cloud-check' : 'bi-database-check'"
      aria-hidden="true"
    ></i>
    <template v-if="meta.source === 'football-data'"
      >Actualizado ahora desde football-data.org</template
    >
    <template v-else
      >Datos guardados · actualizados el {{ formatDateTime(meta.synced_at) }}</template
    >
  </div>
</template>

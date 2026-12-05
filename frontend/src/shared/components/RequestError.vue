<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { ApiError } from '@/shared/api/ApiError'
import { userMessage } from '@/shared/api/errorMessages'
import AppAlert from './AppAlert.vue'

/**
 * Error block with a retry button. For quota errors (429) the button
 * stays disabled with a countdown until the API says it is worth trying again.
 */
const props = defineProps<{ error: unknown }>()
const emit = defineEmits<{ retry: [] }>()

const secondsLeft = ref(0)
let timer: ReturnType<typeof setInterval> | undefined

const apiError = computed(() => (props.error instanceof ApiError ? props.error : null))
const isQuota = computed(() => apiError.value?.status === 429)
const message = computed(() => {
  const base = userMessage(props.error)
  // The countdown below replaces the "try again in N seconds" sentence.
  return isQuota.value ? base.replace(/ Inténtalo de nuevo en \d+ segundos\.$/, '') : base
})

watch(
  () => props.error,
  () => {
    clearInterval(timer)
    secondsLeft.value = apiError.value?.retryAfterSeconds ?? 0
    if (secondsLeft.value > 0) {
      timer = setInterval(() => {
        secondsLeft.value--
        if (secondsLeft.value <= 0) clearInterval(timer)
      }, 1000)
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <AppAlert :variant="isQuota ? 'warning' : 'danger'">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span>
        {{ message }}
        <template v-if="secondsLeft > 0"> Podrás reintentar en {{ secondsLeft }} s.</template>
      </span>
      <button
        type="button"
        class="btn btn-sm btn-light"
        :disabled="secondsLeft > 0"
        @click="emit('retry')"
      >
        <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Reintentar
      </button>
    </div>
  </AppAlert>
</template>

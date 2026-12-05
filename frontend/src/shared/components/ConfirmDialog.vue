<script setup lang="ts">
withDefaults(
  defineProps<{
    open: boolean
    title: string
    message: string
    confirmLabel?: string
    variant?: 'primary' | 'danger'
    loading?: boolean
  }>(),
  { confirmLabel: 'Confirmar', variant: 'primary', loading: false },
)

const emit = defineEmits<{ confirm: []; cancel: [] }>()
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="dialog-backdrop" @click.self="!loading && emit('cancel')">
      <div class="dialog card border-0" role="dialog" aria-modal="true" :aria-label="title">
        <div class="card-body p-4 p-sm-5 text-center">
          <div class="dialog-icon mx-auto mb-3" :class="`dialog-icon-${variant}`">
            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
          </div>
          <h2 class="fs-4 fw-bolder mb-2">{{ title }}</h2>
          <p class="text-gray-700 fw-semibold mb-4">{{ message }}</p>
          <div class="d-flex justify-content-center gap-2">
            <button type="button" class="btn btn-light" :disabled="loading" @click="emit('cancel')">
              Cancelar
            </button>
            <button
              type="button"
              class="btn"
              :class="`btn-${variant}`"
              :disabled="loading"
              @click="emit('confirm')"
            >
              <span
                v-if="loading"
                class="spinner-border spinner-border-sm me-1"
                aria-hidden="true"
              ></span>
              {{ confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.dialog-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1050;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgba($gray-900, 0.35);
}

.dialog {
  width: 100%;
  max-width: 440px;
  border-radius: $border-radius-lg;
  box-shadow: 0 1rem 3rem rgba($gray-900, 0.2);
}

.dialog-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 3.5rem;
  height: 3.5rem;
  border-radius: 50%;
  font-size: 1.75rem;
}

.dialog-icon-danger {
  color: $danger;
  background: $danger-light;
}

.dialog-icon-primary {
  color: $primary;
  background: $primary-light;
}
</style>

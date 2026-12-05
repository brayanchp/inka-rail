<script setup lang="ts">
import { useToastStore } from '@/shared/stores/toastStore'

const toasts = useToastStore()

const ICONS = {
  success: 'bi-check-circle-fill',
  danger: 'bi-x-circle-fill',
  info: 'bi-info-circle-fill',
}
</script>

<template>
  <div class="toast-stack" aria-live="polite">
    <div
      v-for="toast in toasts.toasts"
      :key="toast.id"
      class="app-toast d-flex align-items-center gap-2"
      :class="`app-toast-${toast.variant}`"
      role="status"
    >
      <i class="bi" :class="ICONS[toast.variant]" aria-hidden="true"></i>
      <span class="flex-grow-1">{{ toast.message }}</span>
      <button
        type="button"
        class="btn-close btn-sm"
        aria-label="Cerrar"
        @click="toasts.dismiss(toast.id)"
      ></button>
    </div>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.toast-stack {
  position: fixed;
  right: 1rem;
  bottom: 1rem;
  z-index: 1100;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  max-width: calc(100vw - 2rem);
}

.app-toast {
  min-width: 260px;
  max-width: 420px;
  padding: 0.85rem 1rem;
  border-radius: $border-radius;
  background: $white;
  font-weight: 500;
  box-shadow: 0 0.5rem 1.5rem rgba($gray-900, 0.12);
  border-left: 4px solid;
}

.app-toast-success {
  border-color: $success;
  .bi {
    color: $success;
  }
}

.app-toast-danger {
  border-color: $danger;
  .bi {
    color: $danger;
  }
}

.app-toast-info {
  border-color: $primary;
  .bi {
    color: $primary;
  }
}
</style>

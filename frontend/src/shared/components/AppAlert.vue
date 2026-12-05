<script setup lang="ts">
import { computed } from 'vue'

type Variant = 'danger' | 'warning' | 'info' | 'success'

const props = withDefaults(defineProps<{ variant?: Variant }>(), { variant: 'danger' })

const ICONS: Record<Variant, string> = {
  danger: 'bi-exclamation-octagon',
  warning: 'bi-exclamation-triangle',
  info: 'bi-info-circle',
  success: 'bi-check-circle',
}

const icon = computed(() => ICONS[props.variant])
</script>

<template>
  <div
    class="app-alert d-flex align-items-start gap-3"
    :class="`app-alert-${variant}`"
    role="alert"
  >
    <i class="bi fs-5 lh-1" :class="icon" aria-hidden="true"></i>
    <div class="flex-grow-1"><slot /></div>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.app-alert {
  padding: 0.9rem 1.1rem;
  border-radius: $border-radius;
  border: 1px dashed currentColor;
  font-weight: 500;
}

.app-alert-danger {
  color: $danger;
  background: $danger-light;
}

.app-alert-warning {
  color: darken($warning, 18%);
  background: #fff8dd;
}

.app-alert-info {
  color: $primary;
  background: $primary-light;
}

.app-alert-success {
  color: darken($success, 8%);
  background: #eafff1;
}
</style>

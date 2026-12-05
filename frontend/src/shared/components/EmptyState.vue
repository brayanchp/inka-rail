<script setup lang="ts">
withDefaults(defineProps<{ icon?: string; title: string; text?: string }>(), { icon: 'bi-inbox' })
</script>

<template>
  <div class="empty-state text-center py-5 px-3">
    <div class="empty-icon mx-auto mb-3"><i class="bi" :class="icon" aria-hidden="true"></i></div>
    <div class="fw-bold text-dark fs-5 mb-1">{{ title }}</div>
    <div v-if="text" class="text-gray-500 fw-semibold mb-3">{{ text }}</div>
    <slot />
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.empty-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 4rem;
  height: 4rem;
  border-radius: 50%;
  background: $primary-light;
  color: $primary;
  font-size: 1.75rem;
}
</style>

<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>()
</script>

<template>
  <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="page-title fw-bolder mb-1">{{ title }}</h1>
      <div v-if="subtitle" class="text-gray-500 fw-semibold">{{ subtitle }}</div>
    </div>
    <div v-if="$slots.actions" class="d-flex flex-wrap gap-2">
      <slot name="actions" />
    </div>
  </div>
</template>

<style scoped>
.page-title {
  font-size: 1.5rem;
}
</style>

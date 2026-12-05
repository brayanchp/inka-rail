<script setup lang="ts">
withDefaults(defineProps<{ text?: string }>(), { text: 'Cargando...' })
</script>

<template>
  <div
    class="d-flex align-items-center justify-content-center gap-2 py-5 text-gray-500 fw-semibold"
    role="status"
  >
    <span class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span>
    {{ text }}
  </div>
</template>

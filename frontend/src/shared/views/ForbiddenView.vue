<script setup lang="ts">
import { RouterLink } from 'vue-router'
import EmptyState from '@/shared/components/EmptyState.vue'
</script>

<template>
  <div class="app-card">
    <EmptyState
      icon="bi-shield-x"
      title="No tienes acceso a esta sección"
      text="Tu rol no incluye el permiso necesario. Si crees que es un error, contacta a un administrador."
    >
      <RouterLink :to="{ name: 'dashboard' }" class="btn btn-primary">Volver al inicio</RouterLink>
    </EmptyState>
  </div>
</template>

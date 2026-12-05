<script setup lang="ts">
import { useAuthStore } from '@/modules/auth/stores/authStore'

const auth = useAuthStore()
</script>

<template>
  <section class="card border-0 shadow-sm">
    <div class="card-body p-4 p-lg-5">
      <h1 class="h3 fw-bolder mb-2">Hola, {{ auth.user?.name }}</h1>
      <p class="text-gray-500 fw-semibold mb-4">
        Bienvenido a la plataforma de ligas, equipos y jugadores.
      </p>

      <div class="d-flex flex-wrap gap-2">
        <span class="text-gray-700 fw-semibold me-1">Roles:</span>
        <span v-for="role in auth.user?.roles" :key="role" class="badge text-bg-primary">{{
          role
        }}</span>
        <span v-if="!auth.user?.roles.length" class="text-gray-500">Sin roles asignados</span>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { RouterView } from 'vue-router'
import { APP_NAME } from '@/shared/config/env'

const year = new Date().getFullYear()
</script>

<template>
  <div class="auth-page d-flex flex-column flex-lg-row">
    <!-- Form side -->
    <main class="auth-body d-flex flex-column order-2 order-lg-1">
      <div class="d-flex flex-grow-1 align-items-center justify-content-center">
        <div class="auth-form-wrapper w-100">
          <RouterView />
        </div>
      </div>
      <footer class="auth-footer text-center text-gray-500">
        © {{ year }} {{ APP_NAME }} · Plataforma interna
      </footer>
    </main>

    <!-- Brand side -->
    <aside
      class="auth-aside d-flex flex-column align-items-center justify-content-center text-center order-1 order-lg-2"
    >
      <div class="auth-brand d-flex align-items-center gap-2 mb-lg-5">
        <span class="auth-brand-icon"><i class="bi bi-trophy-fill" aria-hidden="true"></i></span>
        <span class="fs-3 fw-bolder text-white">{{ APP_NAME }}</span>
      </div>

      <svg class="auth-pitch d-none d-lg-block mb-5" viewBox="0 0 400 260" aria-hidden="true">
        <rect x="10" y="10" width="380" height="240" rx="14" />
        <line x1="200" y1="10" x2="200" y2="250" />
        <circle cx="200" cy="130" r="38" />
        <circle cx="200" cy="130" r="4" class="filled" />
        <rect x="10" y="70" width="60" height="120" />
        <rect x="10" y="100" width="22" height="60" />
        <rect x="330" y="70" width="60" height="120" />
        <rect x="368" y="100" width="22" height="60" />
      </svg>

      <h1 class="d-none d-lg-block text-white fw-bolder mb-3 auth-aside-title">
        Ligas, equipos y jugadores en un solo lugar
      </h1>
      <p class="d-none d-lg-block auth-aside-text mb-0">
        Consulta las competiciones de <span class="text-warning fw-bold">football-data.org</span>,
        importa sus equipos y jugadores y gestiona quién puede hacer qué según su
        <span class="text-warning fw-bold">rol</span>.
      </p>
    </aside>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.auth-page {
  min-height: 100vh;
}

.auth-body {
  padding: 2.5rem 1.25rem 1.5rem;

  @media (min-width: 992px) {
    flex: 1 1 50%;
    padding: 2.5rem;
  }
}

.auth-form-wrapper {
  max-width: 500px;
  padding: 1rem 0.5rem;

  @media (min-width: 576px) {
    padding: 2.5rem;
  }
}

.auth-footer {
  font-size: 0.875rem;
  font-weight: 500;
  padding-top: 1.5rem;
}

.auth-aside {
  padding: 1.75rem 1.25rem;
  background:
    radial-gradient(circle at 20% 15%, rgba(255, 255, 255, 0.12), transparent 40%),
    radial-gradient(circle at 85% 90%, rgba(27, 132, 255, 0.45), transparent 45%),
    linear-gradient(140deg, $primary 0%, #0b3aa8 55%, $gray-900 100%);

  @media (min-width: 992px) {
    flex: 1 1 50%;
    padding: 3.75rem;
  }
}

.auth-brand-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.75rem;
  height: 2.75rem;
  border-radius: $border-radius-lg;
  background: rgba(255, 255, 255, 0.15);
  color: $warning;
  font-size: 1.35rem;
}

.auth-pitch {
  width: min(420px, 80%);
  fill: none;
  stroke: rgba(255, 255, 255, 0.55);
  stroke-width: 2;

  .filled {
    fill: rgba(255, 255, 255, 0.75);
  }
}

.auth-aside-title {
  font-size: 2rem;
  max-width: 520px;
}

.auth-aside-text {
  color: rgba(255, 255, 255, 0.85);
  max-width: 480px;
  font-size: 1.05rem;
}
</style>

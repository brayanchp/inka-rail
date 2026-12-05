import './assets/styles/main.scss'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { configureHttpClient } from './shared/api/httpClient'
import { useAuthStore } from './modules/auth/stores/authStore'

const app = createApp(App)

app.use(createPinia())
app.use(router)

const auth = useAuthStore()

configureHttpClient({
  getToken: () => auth.token,
  onUnauthorized: () => {
    auth.clearSession()
    const current = router.currentRoute.value

    if (current.name !== 'login') {
      void router.push({
        name: 'login',
        query: { reason: 'session_expired', redirect: current.fullPath },
      })
    }
  },
})

app.mount('#app')

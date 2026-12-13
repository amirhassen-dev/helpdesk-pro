import { createPinia } from 'pinia'
import { createApp } from 'vue'
import { setupApiInterceptors } from './services/api'
import { useAuthStore } from './stores/auth'
import { useNotificationStore } from './stores/notificationStore'
import { useToastStore } from './stores/toast'
import App from './App.vue'
import router from './router'
import './style.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

setupApiInterceptors({
  router,
  authStore: useAuthStore(pinia),
  notificationStore: useNotificationStore(pinia),
  toastStore: useToastStore(pinia),
})

app.mount('#app')

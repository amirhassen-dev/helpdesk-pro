import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notificationStore'

export const LAST_ACTIVITY_STORAGE_KEY = 'helpdesk_last_activity_at'
export const LOGOUT_REASON_STORAGE_KEY = 'helpdesk_logout_reason'

export function useIdleTimeout() {
  const auth = useAuthStore()
  const notificationStore = useNotificationStore()
  const router = useRouter()

  const configuredMinutes = Number(import.meta.env.VITE_IDLE_TIMEOUT_MINUTES || 5)
  const timeoutMinutes = Number.isFinite(configuredMinutes) && configuredMinutes > 0 ? configuredMinutes : 5
  const idleLimitMs = timeoutMinutes * 60 * 1000
  const warningLeadMs = Math.min(30 * 1000, Math.floor(idleLimitMs / 2))

  const showWarning = ref(false)
  const remainingSeconds = ref(30)

  const activityEvents = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click']
  let checkIntervalId = null
  let listenersAttached = false
  let lastThrottleWrite = 0
  let signingOut = false

  function writeActivity(timestamp = Date.now()) {
    localStorage.setItem(LAST_ACTIVITY_STORAGE_KEY, String(timestamp))
  }

  function handleUserActivity() {
    if (!auth.isAuthenticated || showWarning.value || signingOut) {
      return
    }
    const now = Date.now()
    if (now - lastThrottleWrite >= 2000) {
      lastThrottleWrite = now
      writeActivity(now)
    }
  }

  async function executeIdleLogout() {
    if (signingOut) return
    signingOut = true
    showWarning.value = false
    stopTracking()

    localStorage.setItem(LOGOUT_REASON_STORAGE_KEY, 'idle_timeout')
    try {
      await auth.logout({ silent: true })
    } finally {
      notificationStore.reset()
      signingOut = false
      await router.replace({ name: 'login', query: { reason: 'idle_timeout' } })
    }
  }

  async function stayLoggedIn() {
    const now = Date.now()
    lastThrottleWrite = now
    writeActivity(now)
    showWarning.value = false

    // Keep backend Sanctum token last_used_at in sync with active frontend session
    try {
      await api.get('/auth/me')
    } catch {
      // Global 401 interceptor handles expired tokens automatically
    }
  }

  async function signOutNow() {
    if (signingOut) return
    signingOut = true
    showWarning.value = false
    stopTracking()

    localStorage.removeItem(LOGOUT_REASON_STORAGE_KEY)
    try {
      await auth.logout()
    } finally {
      notificationStore.reset()
      signingOut = false
      await router.replace({ name: 'login' })
    }
  }

  function checkInactivity() {
    if (!auth.isAuthenticated || signingOut) {
      return
    }

    const stored = Number(localStorage.getItem(LAST_ACTIVITY_STORAGE_KEY))
    const lastActivityAt = Number.isFinite(stored) && stored > 0 ? stored : Date.now()
    const elapsed = Date.now() - lastActivityAt

    if (elapsed >= idleLimitMs) {
      executeIdleLogout()
      return
    }

    if (elapsed >= idleLimitMs - warningLeadMs) {
      showWarning.value = true
      remainingSeconds.value = Math.max(1, Math.ceil((idleLimitMs - elapsed) / 1000))
    } else if (showWarning.value) {
      showWarning.value = false
    }
  }

  function handleStorageSync(event) {
    if (event.key === LAST_ACTIVITY_STORAGE_KEY && event.newValue) {
      showWarning.value = false
      return
    }

    if (event.key === 'auth_token' && !event.newValue && auth.isAuthenticated && !signingOut) {
      showWarning.value = false
      stopTracking()
      auth.clearAuth()
      notificationStore.reset()
      const reason = localStorage.getItem(LOGOUT_REASON_STORAGE_KEY)
      router.replace(
        reason === 'idle_timeout'
          ? { name: 'login', query: { reason: 'idle_timeout' } }
          : { name: 'login' }
      )
    }
  }

  function startTracking() {
    if (listenersAttached) return

    const existing = Number(localStorage.getItem(LAST_ACTIVITY_STORAGE_KEY))
    if (!Number.isFinite(existing) || existing <= 0) {
      writeActivity(Date.now())
    } else if (Date.now() - existing >= idleLimitMs) {
      executeIdleLogout()
      return
    }

    lastThrottleWrite = Date.now()
    activityEvents.forEach((evt) => {
      window.addEventListener(evt, handleUserActivity, { passive: true })
    })
    window.addEventListener('storage', handleStorageSync)
    listenersAttached = true

    checkIntervalId = setInterval(checkInactivity, 1000)
  }

  function stopTracking() {
    if (checkIntervalId) {
      clearInterval(checkIntervalId)
      checkIntervalId = null
    }
    if (listenersAttached) {
      activityEvents.forEach((evt) => {
        window.removeEventListener(evt, handleUserActivity)
      })
      window.removeEventListener('storage', handleStorageSync)
      listenersAttached = false
    }
    showWarning.value = false
  }

  watch(
    () => auth.isAuthenticated,
    (isAuth) => {
      if (isAuth) {
        startTracking()
      } else {
        stopTracking()
      }
    },
    { immediate: true }
  )

  onMounted(() => {
    window.addEventListener('storage', handleStorageSync)
  })

  onBeforeUnmount(() => {
    stopTracking()
    window.removeEventListener('storage', handleStorageSync)
  })

  return {
    showWarning,
    remainingSeconds,
    timeoutMinutes,
    stayLoggedIn,
    signOutNow,
  }
}

import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api/v1',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

let interceptorsConfigured = false

export function setupApiInterceptors({ router, authStore, notificationStore, toastStore }) {
  if (interceptorsConfigured) return
  interceptorsConfigured = true

  api.interceptors.request.use((config) => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  })

  api.interceptors.response.use(
    (response) => response,
    (error) => {
      const status = error.response?.status
      const requestUrl = error.config?.url || ''
      const isAuthCredentialAction =
        requestUrl.includes('/auth/login') ||
        requestUrl.includes('/auth/register') ||
        requestUrl.includes('/auth/reset-password')

      if (status === 401 && !isAuthCredentialAction) {
        const hadToken = Boolean(localStorage.getItem('auth_token') || authStore?.token)
        const errorCode = error.response?.data?.code
        const isIdleTimeout = errorCode === 'SESSION_IDLE_TIMEOUT'

        authStore?.clearAuth()
        notificationStore?.reset()

        if (isIdleTimeout) {
          localStorage.setItem('helpdesk_logout_reason', 'idle_timeout')
        }

        const currentName = router?.currentRoute?.value?.name
        if (currentName && currentName !== 'login') {
          router.replace(
            isIdleTimeout
              ? { name: 'login', query: { reason: 'idle_timeout' } }
              : { name: 'login' }
          )
        }

        if (hadToken && !isIdleTimeout && !error.config?.skipSessionExpiredToast) {
          toastStore?.show('Your session has expired. Please sign in again.', 'error')
        }
      } else if (status === 403 && !requestUrl.includes('/auth/login')) {
        const message =
          error.response?.data?.message ||
          'Access Denied. You do not have permission to perform this action.'
        toastStore?.show(message, 'error')
      } else if (status === 422 && !isAuthCredentialAction) {
        const errors = error.response?.data?.errors
        const firstFieldError = errors ? Object.values(errors).flat()[0] : null
        const message =
          firstFieldError ||
          error.response?.data?.message ||
          'Validation failed. Please review your input.'
        error.userMessage = message

        if (!error.config?.skipValidationToast) {
          toastStore?.show(message, 'error')
        }
      }

      return Promise.reject(error)
    }
  )
}

export default api

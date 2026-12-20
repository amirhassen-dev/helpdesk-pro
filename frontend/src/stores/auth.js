import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('auth_token') || null)
  const loading = ref(false)
  const initialized = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const role = computed(() => user.value?.role || null)
  const userType = computed(() => user.value?.user_type || null)

  const homeRoute = computed(() => {
    if (role.value === 'admin') return '/admin/dashboard'
    if (role.value === 'agent') return '/agent/dashboard'
    if (role.value === 'requester') return '/requester/dashboard'
    return '/login'
  })

  function setSession(newToken, newUser) {
    token.value = newToken
    user.value = newUser
    initialized.value = true
    if (newToken) {
      localStorage.setItem('auth_token', newToken)
      localStorage.setItem('helpdesk_last_activity_at', String(Date.now()))
      localStorage.removeItem('helpdesk_logout_reason')
    } else {
      localStorage.removeItem('auth_token')
    }
  }

  function clearAuth() {
    token.value = null
    user.value = null
    initialized.value = true
    localStorage.removeItem('auth_token')
    localStorage.removeItem('helpdesk_last_activity_at')
  }

  async function register(payload) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/register', payload)
      setSession(data.token, data.user)
      return data
    } finally {
      loading.value = false
    }
  }

  async function login(credentials) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/login', credentials)
      setSession(data.token, data.user)
      return data
    } finally {
      loading.value = false
    }
  }

  async function fetchMe() {
    if (!token.value) {
      initialized.value = true
      user.value = null
      return null
    }
    loading.value = true
    try {
      const { data } = await api.get('/auth/me')
      user.value = data.user ?? data
      return user.value
    } catch {
      clearAuth()
      return null
    } finally {
      initialized.value = true
      loading.value = false
    }
  }

  async function logout(options = {}) {
    loading.value = true
    try {
      if (token.value) {
        await api.post('/auth/logout', {}, { skipSessionExpiredToast: Boolean(options.silent) })
      }
    } catch {
      // Ignore network/token errors during logout cleanup
    } finally {
      clearAuth()
      loading.value = false
    }
  }

  async function forgotPassword(email) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/forgot-password', { email })
      return data
    } finally {
      loading.value = false
    }
  }

  async function verifyOtp(payload) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/verify-otp', payload)
      return data
    } finally {
      loading.value = false
    }
  }

  async function resetPassword(payload) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/reset-password', payload)
      clearAuth()
      return data
    } finally {
      loading.value = false
    }
  }

  return {
    user,
    token,
    loading,
    initialized,
    isAuthenticated,
    role,
    userType,
    homeRoute,
    register,
    login,
    fetchMe,
    logout,
    forgotPassword,
    verifyOtp,
    resetPassword,
    clearAuth,
  }
})

import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useNotificationStore = defineStore('notifications', () => {
  const notifications = ref([])
  const unreadCount = ref(0)
  const loading = ref(false)
  let pollInterval = null

  async function fetchNotifications(page = 1) {
    loading.value = true
    try {
      const { data } = await api.get('/notifications', { params: { page } })
      notifications.value = data.data?.items || []
      unreadCount.value = Number(data.data?.unread_count ?? 0)
      return data.data
    } catch {
      return null
    } finally {
      loading.value = false
    }
  }

  async function markAsRead(id) {
    const { data } = await api.patch(`/notifications/${id}/read`)
    const idx = notifications.value.findIndex((n) => n.id === id)
    if (idx !== -1) {
      if (!notifications.value[idx].is_read) {
        unreadCount.value = Math.max(0, unreadCount.value - 1)
      }
      notifications.value[idx] = { ...notifications.value[idx], ...(data.data || {}), is_read: true }
    }
    return data
  }

  async function markAllAsRead() {
    const { data } = await api.patch('/notifications/read-all')
    notifications.value = notifications.value.map((n) => ({ ...n, is_read: true }))
    unreadCount.value = 0
    return data
  }

  function startPolling() {
    if (pollInterval) return
    fetchNotifications()
    pollInterval = setInterval(() => {
      fetchNotifications()
    }, 30000)
  }

  function stopPolling() {
    if (pollInterval) {
      clearInterval(pollInterval)
      pollInterval = null
    }
  }

  function reset() {
    stopPolling()
    notifications.value = []
    unreadCount.value = 0
  }

  return {
    notifications,
    unreadCount,
    loading,
    fetchNotifications,
    markAsRead,
    markAllAsRead,
    startPolling,
    stopPolling,
    reset,
  }
})

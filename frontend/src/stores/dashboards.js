import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useDashboardStore = defineStore('dashboards', () => {
  const adminData = ref(null)
  const agentData = ref(null)
  const requesterData = ref(null)
  const loading = ref(false)
  const error = ref('')

  async function fetchAdminDashboard() {
    loading.value = true
    error.value = ''
    try {
      const { data } = await api.get('/admin/dashboard')
      adminData.value = data.data
      return adminData.value
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load admin dashboard.'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function fetchAgentDashboard() {
    loading.value = true
    error.value = ''
    try {
      const { data } = await api.get('/agent/dashboard')
      agentData.value = data.data
      return agentData.value
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load agent dashboard.'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function fetchRequesterDashboard() {
    loading.value = true
    error.value = ''
    try {
      const { data } = await api.get('/requester/dashboard')
      requesterData.value = data.data
      return requesterData.value
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load requester dashboard.'
      throw err
    } finally {
      loading.value = false
    }
  }

  return {
    adminData,
    agentData,
    requesterData,
    loading,
    error,
    fetchAdminDashboard,
    fetchAgentDashboard,
    fetchRequesterDashboard,
  }
})

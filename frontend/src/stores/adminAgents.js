import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useAdminAgentStore = defineStore('adminAgents', () => {
  const agents = ref([])
  const categories = ref([])
  const loading = ref(false)

  async function fetchCategories() {
    const { data } = await api.get('/admin/categories')
    categories.value = data.data || []
    return categories.value
  }

  async function fetchAgents() {
    loading.value = true
    try {
      const { data } = await api.get('/admin/agents')
      agents.value = data.data || []
      return agents.value
    } finally {
      loading.value = false
    }
  }

  async function createAgent(payload) {
    const { data } = await api.post('/admin/agents', payload)
    await fetchAgents()
    return data
  }

  async function updateAgent(id, payload) {
    const { data } = await api.put(`/admin/agents/${id}`, payload)
    await fetchAgents()
    return data
  }

  async function toggleAvailability(id, payload) {
    const { data } = await api.patch(`/admin/agents/${id}/availability`, payload)
    const updated = data.data
    if (updated) {
      const idx = agents.value.findIndex((a) => a.id === id)
      if (idx !== -1) {
        agents.value[idx] = updated
      }
    }
    return data
  }

  async function fetchMatchingAgents(categoryId) {
    const { data } = await api.get('/admin/agents/matching', {
      params: { category_id: categoryId },
    })
    return data.data
  }

  return {
    agents,
    categories,
    loading,
    fetchCategories,
    fetchAgents,
    createAgent,
    updateAgent,
    toggleAvailability,
    fetchMatchingAgents,
  }
})

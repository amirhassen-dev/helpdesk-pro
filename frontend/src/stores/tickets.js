import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useTicketStore = defineStore('tickets', () => {
  const tickets = ref([])
  const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  })
  const categories = ref([])
  const currentTicket = ref(null)
  const loading = ref(false)

  async function fetchActiveCategories() {
    const { data } = await api.get('/categories')
    categories.value = data.data || []
    return categories.value
  }

  async function fetchTickets(params = {}) {
    loading.value = true
    try {
      const cleanParams = Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined)
      )
      const { data } = await api.get('/tickets', { params: cleanParams })
      tickets.value = data.data?.items || []
      meta.value = data.data?.meta || meta.value
      return data
    } finally {
      loading.value = false
    }
  }

  async function createTicket(payload) {
    const { data } = await api.post('/tickets', payload)
    return data
  }

  async function fetchTicket(id) {
    const { data } = await api.get(`/tickets/${id}`)
    currentTicket.value = data.data
    return currentTicket.value
  }

  async function updateTicket(id, payload) {
    const { data } = await api.put(`/tickets/${id}`, payload)
    currentTicket.value = data.data
    return data
  }

  async function assignTicket(id, payload) {
    const { data } = await api.post(`/tickets/${id}/assign`, payload)
    const updated = data.data
    if (updated) {
      const idx = tickets.value.findIndex((t) => t.id === id)
      if (idx !== -1) {
        tickets.value[idx] = updated
      }
      if (currentTicket.value?.id === id) {
        currentTicket.value = updated
      }
    }
    return data
  }

  return {
    tickets,
    meta,
    categories,
    currentTicket,
    loading,
    fetchActiveCategories,
    fetchTickets,
    createTicket,
    fetchTicket,
    updateTicket,
    assignTicket,
  }
})

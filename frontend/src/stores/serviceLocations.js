import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useServiceLocationStore = defineStore('serviceLocations', () => {
  const locations = ref([])
  const loading = ref(false)

  async function fetchMyLocations() {
    loading.value = true
    try {
      const { data } = await api.get('/service-locations')
      locations.value = data.data || []
      return locations.value
    } finally {
      loading.value = false
    }
  }

  async function createLocation(payload) {
    const { data } = await api.post('/service-locations', payload)
    await fetchMyLocations()
    return data
  }

  async function updateLocation(id, payload) {
    const { data } = await api.put(`/service-locations/${id}`, payload)
    await fetchMyLocations()
    return data
  }

  async function deleteLocation(id) {
    const { data } = await api.delete(`/service-locations/${id}`)
    locations.value = locations.value.filter((loc) => loc.id !== id)
    return data
  }

  return {
    locations,
    loading,
    fetchMyLocations,
    createLocation,
    updateLocation,
    deleteLocation,
  }
})

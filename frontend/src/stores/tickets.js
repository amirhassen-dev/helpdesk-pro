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
  const callLogs = ref([])
  const appointments = ref([])
  const requesterLocations = ref([])
  const todayAppointments = ref([])
  const comments = ref([])
  const attachments = ref([])
  const workLogs = ref([])
  const totalTimeSpentMinutes = ref(0)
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

  async function fetchCallLogs(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/call-logs`)
    callLogs.value = data.data || []
    return callLogs.value
  }

  async function createCallLog(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/call-logs`, payload)
    if (data.data) {
      callLogs.value = [data.data, ...callLogs.value]
    }
    return data
  }

  async function saveDiagnosis(ticketId, payload) {
    const { data } = await api.patch(`/tickets/${ticketId}/diagnosis`, payload)
    if (data.data) {
      currentTicket.value = data.data
    }
    return data
  }

  async function fetchRequesterLocations(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/requester-locations`)
    requesterLocations.value = data.data || []
    return requesterLocations.value
  }

  async function fetchAppointments(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/appointments`)
    appointments.value = data.data || []
    return appointments.value
  }

  async function createAppointment(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/appointments`, payload)
    await Promise.all([fetchAppointments(ticketId), fetchTicket(ticketId)])
    return data
  }

  async function updateAppointment(appointmentId, ticketId, payload) {
    const { data } = await api.put(`/appointments/${appointmentId}`, payload)
    await fetchAppointments(ticketId)
    return data
  }

  async function updateAppointmentStatus(appointmentId, ticketId, payload) {
    const { data } = await api.patch(`/appointments/${appointmentId}/status`, payload)
    if (ticketId) {
      await fetchAppointments(ticketId)
    }
    return data
  }

  async function fetchTodayAppointments() {
    const { data } = await api.get('/agent/appointments/today')
    todayAppointments.value = data.data || []
    return todayAppointments.value
  }

  async function fetchComments(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/comments`)
    comments.value = data.data || []
    return comments.value
  }

  async function createComment(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/comments`, payload)
    if (data.data) {
      comments.value = [...comments.value, data.data]
    }
    return data
  }

  async function updateComment(commentId, ticketId, payload) {
    const { data } = await api.put(`/comments/${commentId}`, payload)
    await fetchComments(ticketId)
    return data
  }

  async function deleteComment(commentId, ticketId) {
    const { data } = await api.delete(`/comments/${commentId}`)
    await fetchComments(ticketId)
    return data
  }

  async function fetchAttachments(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/attachments`)
    attachments.value = data.data || []
    return attachments.value
  }

  async function uploadAttachment(ticketId, file) {
    const fd = new FormData()
    fd.append('file', file)
    const { data } = await api.post(`/tickets/${ticketId}/attachments`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    if (data.data) {
      attachments.value = [data.data, ...attachments.value]
    }
    return data
  }

  async function downloadAttachmentBlob(attachmentId, fileName) {
    const response = await api.get(`/attachments/${attachmentId}/download`, {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', fileName || 'attachment')
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  }

  async function deleteAttachment(attachmentId, ticketId) {
    const { data } = await api.delete(`/attachments/${attachmentId}`)
    await fetchAttachments(ticketId)
    return data
  }

  async function fetchWorkLogs(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/work-logs`)
    workLogs.value = data.data?.items || []
    totalTimeSpentMinutes.value = Number(data.data?.total_time_spent_minutes ?? 0)
    return data.data
  }

  async function createWorkLog(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/work-logs`, payload)
    await fetchWorkLogs(ticketId)
    return data
  }

  async function resolveTicket(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/resolve`, payload)
    if (data.data) {
      currentTicket.value = data.data
    }
    return data
  }

  async function closeTicket(ticketId) {
    const { data } = await api.post(`/tickets/${ticketId}/close`)
    if (data.data) {
      currentTicket.value = data.data
    }
    return data
  }

  async function reopenTicket(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/reopen`, payload)
    if (data.data) {
      currentTicket.value = data.data
    }
    return data
  }

  return {
    tickets,
    meta,
    categories,
    currentTicket,
    callLogs,
    appointments,
    requesterLocations,
    todayAppointments,
    comments,
    attachments,
    workLogs,
    totalTimeSpentMinutes,
    loading,
    fetchActiveCategories,
    fetchTickets,
    createTicket,
    fetchTicket,
    updateTicket,
    assignTicket,
    fetchCallLogs,
    createCallLog,
    saveDiagnosis,
    fetchRequesterLocations,
    fetchAppointments,
    createAppointment,
    updateAppointment,
    updateAppointmentStatus,
    fetchTodayAppointments,
    fetchComments,
    createComment,
    updateComment,
    deleteComment,
    fetchAttachments,
    uploadAttachment,
    downloadAttachmentBlob,
    deleteAttachment,
    fetchWorkLogs,
    createWorkLog,
    resolveTicket,
    closeTicket,
    reopenTicket,
  }
})

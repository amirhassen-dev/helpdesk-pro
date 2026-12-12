import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useQuotationPaymentStore = defineStore('quotationsPayments', () => {
  const ticketQuotations = ref([])
  const ticketPayments = ref([])
  const adminQuotations = ref([])
  const adminQuotationsMeta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  })
  const adminPayments = ref([])
  const adminPaymentsMeta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  })
  const loading = ref(false)

  async function fetchTicketQuotations(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/quotations`)
    ticketQuotations.value = data.data || []
    return ticketQuotations.value
  }

  async function createQuotation(ticketId, payload) {
    const { data } = await api.post(`/tickets/${ticketId}/quotations`, payload)
    await fetchTicketQuotations(ticketId)
    return data
  }

  async function customerRespondQuotation(quotationId, ticketId, payload) {
    const { data } = await api.patch(`/quotations/${quotationId}/customer-respond`, payload)
    await Promise.all([fetchTicketQuotations(ticketId), fetchTicketPayments(ticketId)])
    return data
  }

  async function fetchTicketPayments(ticketId) {
    const { data } = await api.get(`/tickets/${ticketId}/payments`)
    ticketPayments.value = data.data || []
    return ticketPayments.value
  }

  async function submitPayment(ticketId, formData) {
    const { data } = await api.post(`/tickets/${ticketId}/payments`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    await fetchTicketPayments(ticketId)
    return data
  }

  async function fetchAdminQuotations(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/quotations', { params })
      adminQuotations.value = data.data?.items || []
      adminQuotationsMeta.value = data.data?.meta || adminQuotationsMeta.value
      return data
    } finally {
      loading.value = false
    }
  }

  async function adminApproveQuotation(quotationId, payload) {
    const { data } = await api.patch(`/quotations/${quotationId}/admin-approve`, payload)
    return data
  }

  async function fetchAdminPayments(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/payments', { params })
      adminPayments.value = data.data?.items || []
      adminPaymentsMeta.value = data.data?.meta || adminPaymentsMeta.value
      return data
    } finally {
      loading.value = false
    }
  }

  async function verifyPayment(paymentId, payload) {
    const { data } = await api.patch(`/payments/${paymentId}/verify`, payload)
    return data
  }

  async function fetchProofBlob(transactionId) {
    const response = await api.get(`/payment-transactions/${transactionId}/proof`, {
      responseType: 'blob',
    })
    return {
      blob: response.data,
      contentType: response.headers['content-type'] || response.data.type || 'application/octet-stream',
    }
  }

  return {
    ticketQuotations,
    ticketPayments,
    adminQuotations,
    adminQuotationsMeta,
    adminPayments,
    adminPaymentsMeta,
    loading,
    fetchTicketQuotations,
    createQuotation,
    customerRespondQuotation,
    fetchTicketPayments,
    submitPayment,
    fetchAdminQuotations,
    adminApproveQuotation,
    fetchAdminPayments,
    verifyPayment,
    fetchProofBlob,
  }
})

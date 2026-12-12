import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useAdminReportStore = defineStore('adminReports', () => {
  const reports = ref(null)
  const loading = ref(false)
  const exporting = ref(false)

  async function fetchReports(params = {}) {
    loading.value = true
    try {
      const cleanParams = Object.fromEntries(
        Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined)
      )
      const { data } = await api.get('/admin/reports', { params: cleanParams })
      reports.value = data.data
      return reports.value
    } finally {
      loading.value = false
    }
  }

  async function exportCsv({ type, from_date, to_date }) {
    exporting.value = true
    try {
      const cleanParams = Object.fromEntries(
        Object.entries({ type, from_date, to_date }).filter(
          ([, v]) => v !== '' && v !== null && v !== undefined
        )
      )
      const response = await api.get('/admin/reports/export', {
        params: cleanParams,
        responseType: 'blob',
      })

      const disposition = response.headers['content-disposition'] || ''
      const match = disposition.match(/filename="?([^"]+)"?/i)
      const filename = match?.[1] || `helpdesk-${type}-report.csv`

      const blob = new Blob([response.data], { type: 'text/csv;charset=utf-8;' })
      const url = window.URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.setAttribute('download', filename)
      document.body.appendChild(link)
      link.click()
      document.body.removeChild(link)
      window.URL.revokeObjectURL(url)
    } finally {
      exporting.value = false
    }
  }

  return {
    reports,
    loading,
    exporting,
    fetchReports,
    exportCsv,
  }
})

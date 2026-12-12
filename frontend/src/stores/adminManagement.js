import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

const defaultMeta = () => ({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
  from: 0,
  to: 0,
})

function cleanQuery(params = {}) {
  return Object.fromEntries(
    Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined)
  )
}

export const useAdminManagementStore = defineStore('adminManagement', () => {
  const users = ref([])
  const usersMeta = ref(defaultMeta())

  const categories = ref([])
  const categoriesMeta = ref(defaultMeta())

  const departments = ref([])
  const departmentsMeta = ref(defaultMeta())

  const organizations = ref([])
  const organizationsMeta = ref(defaultMeta())

  const loading = ref(false)

  // Users
  async function fetchUsers(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/users', { params: cleanQuery(params) })
      users.value = data.data?.items || []
      usersMeta.value = data.data?.meta || defaultMeta()
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createUser(payload) {
    const { data } = await api.post('/admin/users', payload)
    return data
  }

  async function updateUser(id, payload) {
    const { data } = await api.put(`/admin/users/${id}`, payload)
    return data
  }

  async function toggleUserStatus(id, isActive) {
    const { data } = await api.patch(`/admin/users/${id}/status`, { is_active: isActive })
    const idx = users.value.findIndex((u) => u.id === id)
    if (idx !== -1 && data.data) {
      users.value[idx] = data.data
    }
    return data
  }

  // Categories
  async function fetchCategories(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/categories', { params: cleanQuery(params) })
      if (Array.isArray(data.data)) {
        categories.value = data.data
        return data.data
      }
      categories.value = data.data?.items || []
      categoriesMeta.value = data.data?.meta || defaultMeta()
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createCategory(payload) {
    const { data } = await api.post('/admin/categories', payload)
    return data
  }

  async function updateCategory(id, payload) {
    const { data } = await api.put(`/admin/categories/${id}`, payload)
    return data
  }

  async function toggleCategoryStatus(id, isActive) {
    const { data } = await api.patch(`/admin/categories/${id}/status`, { is_active: isActive })
    const idx = categories.value.findIndex((c) => c.id === id)
    if (idx !== -1 && data.data) {
      categories.value[idx] = data.data
    }
    return data
  }

  // Departments
  async function fetchDepartments(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/departments', { params: cleanQuery(params) })
      if (Array.isArray(data.data)) {
        departments.value = data.data
        return data.data
      }
      departments.value = data.data?.items || []
      departmentsMeta.value = data.data?.meta || defaultMeta()
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createDepartment(payload) {
    const { data } = await api.post('/admin/departments', payload)
    return data
  }

  async function updateDepartment(id, payload) {
    const { data } = await api.put(`/admin/departments/${id}`, payload)
    return data
  }

  async function toggleDepartmentStatus(id, isActive) {
    const { data } = await api.patch(`/admin/departments/${id}/status`, { is_active: isActive })
    const idx = departments.value.findIndex((d) => d.id === id)
    if (idx !== -1 && data.data) {
      departments.value[idx] = data.data
    }
    return data
  }

  // Organizations
  async function fetchOrganizations(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/organizations', { params: cleanQuery(params) })
      if (Array.isArray(data.data)) {
        organizations.value = data.data
        return data.data
      }
      organizations.value = data.data?.items || []
      organizationsMeta.value = data.data?.meta || defaultMeta()
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createOrganization(payload) {
    const { data } = await api.post('/admin/organizations', payload)
    return data
  }

  async function updateOrganization(id, payload) {
    const { data } = await api.put(`/admin/organizations/${id}`, payload)
    return data
  }

  async function toggleOrganizationStatus(id, isActive) {
    const { data } = await api.patch(`/admin/organizations/${id}/status`, { is_active: isActive })
    const idx = organizations.value.findIndex((o) => o.id === id)
    if (idx !== -1 && data.data) {
      organizations.value[idx] = data.data
    }
    return data
  }

  return {
    users,
    usersMeta,
    categories,
    categoriesMeta,
    departments,
    departmentsMeta,
    organizations,
    organizationsMeta,
    loading,
    fetchUsers,
    createUser,
    updateUser,
    toggleUserStatus,
    fetchCategories,
    createCategory,
    updateCategory,
    toggleCategoryStatus,
    fetchDepartments,
    createDepartment,
    updateDepartment,
    toggleDepartmentStatus,
    fetchOrganizations,
    createOrganization,
    updateOrganization,
    toggleOrganizationStatus,
  }
})

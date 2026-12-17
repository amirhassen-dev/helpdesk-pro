<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import Pagination from '@/components/Pagination.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import PasswordRequirementsHint from '@/components/PasswordRequirementsHint.vue'
import { useAdminManagementStore } from '@/stores/adminManagement'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import {
  collectFieldErrors,
  normalizePhoneNumber,
  sanitizeEmail,
  sanitizeSingleLine,
  validateEmail,
  validatePersonName,
  validatePhoneNumber,
  validateStrongPassword,
} from '@/utils/validation'

const store = useAdminManagementStore()
const auth = useAuthStore()
const toast = useToastStore()

const filters = reactive({
  search: '',
  role: '',
  user_type: '',
  is_active: '',
  page: 1,
})

const modalOpen = ref(false)
const editingId = ref(null)
const saving = ref(false)
const formError = ref('')
const fieldErrors = ref({})

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  role: 'requester',
  user_type: 'internal',
  department_id: '',
  customer_organization_id: '',
  is_active: true,
})

const isEditMode = computed(() => Boolean(editingId.value))

watch(
  () => form.role,
  (newRole) => {
    if (['admin', 'agent'].includes(newRole)) {
      form.user_type = 'internal'
      form.customer_organization_id = ''
    }
  }
)

watch(
  () => form.user_type,
  (newType) => {
    if (newType === 'internal') {
      form.customer_organization_id = ''
    } else {
      form.department_id = ''
    }
  }
)

let searchTimer = null
watch(
  () => filters.search,
  () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      loadUsers(1)
    }, 300)
  }
)

async function loadUsers(page = 1) {
  filters.page = page
  await store.fetchUsers({ ...filters })
}

function resetFilters() {
  Object.assign(filters, {
    search: '',
    role: '',
    user_type: '',
    is_active: '',
    page: 1,
  })
  loadUsers(1)
}

function openCreateModal() {
  editingId.value = null
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    role: 'requester',
    user_type: 'internal',
    department_id: '',
    customer_organization_id: '',
    is_active: true,
  })
  modalOpen.value = true
}

function openEditModal(user) {
  editingId.value = user.id
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    name: user.name,
    email: user.email,
    phone: user.phone || '',
    password: '',
    password_confirmation: '',
    role: user.role,
    user_type: user.user_type,
    department_id: user.department_id || '',
    customer_organization_id: user.customer_organization_id || '',
    is_active: Boolean(user.is_active),
  })
  modalOpen.value = true
}

async function submitForm() {
  formError.value = ''
  fieldErrors.value = {}

  const validation = collectFieldErrors({
    name: validatePersonName(form.name, 'Full name'),
    email: validateEmail(form.email, { required: true, label: 'Email' }),
    phone: validatePhoneNumber(form.phone, { required: true, label: 'Phone number' }),
    password: validateStrongPassword(form.password, {
      required: !isEditMode.value,
      confirmation: form.password_confirmation,
      checkConfirmation: !isEditMode.value,
    }),
  })
  if (!validation.valid) {
    formError.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  saving.value = true

  const payload = {
    name: sanitizeSingleLine(form.name),
    email: sanitizeEmail(form.email),
    phone: normalizePhoneNumber(form.phone),
    role: form.role,
    user_type: form.user_type,
    department_id: form.user_type === 'internal' && form.department_id ? Number(form.department_id) : null,
    customer_organization_id:
      form.user_type === 'external' && form.customer_organization_id
        ? Number(form.customer_organization_id)
        : null,
    is_active: Boolean(form.is_active),
  }

  if (form.password) {
    payload.password = form.password
    if (!isEditMode.value) {
      payload.password_confirmation = form.password_confirmation
    }
  }

  try {
    if (isEditMode.value) {
      await store.updateUser(editingId.value, payload)
      toast.show('User updated successfully.')
    } else {
      await store.createUser(payload)
      toast.show('User created successfully.')
    }
    modalOpen.value = false
    await loadUsers(filters.page)
  } catch (err) {
    fieldErrors.value = err.response?.data?.errors || {}
    formError.value = err.response?.data?.message || 'Unable to save user.'
  } finally {
    saving.value = false
  }
}

async function toggleStatus(user) {
  try {
    const res = await store.toggleUserStatus(user.id, !user.is_active)
    toast.show(res.message || 'User status updated.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to change user status.', 'error')
  }
}

onMounted(async () => {
  await Promise.all([
    store.fetchDepartments(),
    store.fetchOrganizations(),
    loadUsers(1),
  ])
})
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-slate-900">Users Management</h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Create and manage Internal Employees, Agents, Admins, and External Customer accounts.
          </p>
        </div>

        <button
          type="button"
          class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
          @click="openCreateModal"
        >
          + Add User
        </button>
      </div>

      <!-- Filter Toolbar -->
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
          <div class="lg:col-span-2">
            <label class="block text-xs font-medium text-slate-600">Search Name, Email, Phone</label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Search users..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600">Role</label>
            <select
              v-model="filters.role"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              @change="loadUsers(1)"
            >
              <option value="">All Roles</option>
              <option value="admin">Admin</option>
              <option value="agent">Agent</option>
              <option value="requester">Requester</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600">User Type</label>
            <select
              v-model="filters.user_type"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              @change="loadUsers(1)"
            >
              <option value="">All Types</option>
              <option value="internal">Internal</option>
              <option value="external">External</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600">Status</label>
            <select
              v-model="filters.is_active"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              @change="loadUsers(1)"
            >
              <option value="">All</option>
              <option value="true">Active</option>
              <option value="false">Inactive</option>
            </select>
          </div>
        </div>

        <div class="mt-3 flex justify-end">
          <button
            type="button"
            class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
            @click="resetFilters"
          >
            Clear Filters
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <LoadingSkeleton v-if="store.loading" variant="table" :rows="6" />

        <EmptyState
          v-else-if="!store.users.length"
          title="No users match the selected filters"
          description="Reset your filter criteria or create a new user account."
          action-label="+ Add User"
          @action="openCreateModal"
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">User</th>
                <th class="px-5 py-3.5">Phone</th>
                <th class="px-5 py-3.5">Role &amp; Type</th>
                <th class="px-5 py-3.5">Department / Organization</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr v-for="user in store.users" :key="user.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-900">{{ user.name }}</p>
                  <p class="text-xs text-slate-500">{{ user.email }}</p>
                </td>
                <td class="px-5 py-4 font-mono text-xs text-slate-700">{{ user.phone || '—' }}</td>
                <td class="px-5 py-4">
                  <div class="flex flex-wrap gap-1.5">
                    <span
                      class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold uppercase text-[#2563EB]"
                    >
                      {{ user.role }}
                    </span>
                    <span
                      class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] uppercase text-slate-700"
                    >
                      {{ user.user_type }}
                    </span>
                  </div>
                </td>
                <td class="px-5 py-4 text-xs text-slate-700">
                  {{
                    user.department?.name ||
                    user.customer_organization?.organization_name ||
                    '—'
                  }}
                </td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                    :class="
                      user.is_active
                        ? 'bg-emerald-100 text-emerald-800'
                        : 'bg-slate-200 text-slate-600'
                    "
                  >
                    {{ user.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right">
                  <div class="flex justify-end gap-2">
                    <button
                      type="button"
                      class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      @click="openEditModal(user)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      :disabled="user.id === auth.user?.id && user.is_active"
                      :title="
                        user.id === auth.user?.id && user.is_active
                          ? 'Cannot deactivate your own account'
                          : ''
                      "
                      class="rounded-lg border px-3 py-1.5 text-xs font-medium transition disabled:cursor-not-allowed disabled:opacity-45"
                      :class="
                        user.is_active
                          ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100'
                          : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                      "
                      @click="toggleStatus(user)"
                    >
                      {{ user.is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="store.usersMeta" @page-change="loadUsers" />
      </div>
    </div>

    <!-- Create / Edit User Modal -->
    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="modalOpen = false" />
      <div
        class="relative z-10 max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-4">
          <h3 class="text-lg font-bold text-slate-900">
            {{ isEditMode ? 'Edit User' : 'Create User' }}
          </h3>
          <button
            type="button"
            class="text-xs font-medium text-slate-500 hover:text-slate-900"
            @click="modalOpen = false"
          >
            Close
          </button>
        </div>

        <form class="mt-5 space-y-4" novalidate @submit.prevent="submitForm">
          <div
            v-if="formError"
            class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"
          >
            {{ formError }}
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-medium text-slate-700">Full Name *</label>
              <input
                v-model="form.name"
                type="text"
                required
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.name" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.name[0] }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">Email *</label>
              <input
                v-model="form.email"
                type="email"
                required
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.email[0] }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">Phone *</label>
              <input
                v-model="form.phone"
                type="text"
                required
                placeholder="+2519..."
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 font-mono text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.phone" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.phone[0] }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">
                Password {{ isEditMode ? '(leave blank to keep)' : '*' }}
              </label>
              <PasswordInput
                v-model="form.password"
                minlength="8"
                maxlength="64"
                autocomplete="new-password"
                placeholder="Min 8 chars, mixed case, number & symbol"
                class="mt-1"
              />
              <PasswordRequirementsHint
                v-if="!isEditMode || form.password"
                :password="form.password"
              />
              <p v-if="fieldErrors.password" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.password[0] }}
              </p>
            </div>

            <div v-if="!isEditMode">
              <label class="block text-xs font-medium text-slate-700">Confirm Password *</label>
              <PasswordInput
                v-model="form.password_confirmation"
                minlength="8"
                maxlength="64"
                autocomplete="new-password"
                placeholder="Repeat password"
                class="mt-1"
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">Role *</label>
              <select
                v-model="form.role"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              >
                <option value="requester">Requester</option>
                <option value="agent">Agent</option>
                <option value="admin">Admin</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">User Type *</label>
              <select
                v-model="form.user_type"
                :disabled="['admin', 'agent'].includes(form.role)"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none disabled:bg-slate-100"
              >
                <option value="internal">Internal</option>
                <option value="external">External</option>
              </select>
              <p v-if="fieldErrors.user_type" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.user_type[0] }}
              </p>
            </div>
          </div>

          <div v-if="form.user_type === 'internal'">
            <label class="block text-xs font-medium text-slate-700">Department</label>
            <select
              v-model="form.department_id"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            >
              <option value="">None / Unassigned</option>
              <option v-for="dept in store.departments" :key="dept.id" :value="dept.id">
                {{ dept.name }}
              </option>
            </select>
          </div>

          <div v-else>
            <label class="block text-xs font-medium text-slate-700">Customer Organization</label>
            <select
              v-model="form.customer_organization_id"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            >
              <option value="">Individual Customer (No Organization)</option>
              <option v-for="org in store.organizations" :key="org.id" :value="org.id">
                {{ org.organization_name }}
              </option>
            </select>
          </div>

          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
            <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-[#2563EB]" />
            Account is active
          </label>

          <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
              @click="modalOpen = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              {{ saving ? 'Saving...' : isEditMode ? 'Update User' : 'Create User' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

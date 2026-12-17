<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import Pagination from '@/components/Pagination.vue'
import { useAdminManagementStore } from '@/stores/adminManagement'
import { useToastStore } from '@/stores/toast'
import {
  collectFieldErrors,
  normalizePhoneNumber,
  sanitizeEmail,
  sanitizeMultiLine,
  sanitizeSingleLine,
  validateEmail,
  validatePhoneNumber,
  validateTextLength,
} from '@/utils/validation'

const store = useAdminManagementStore()
const toast = useToastStore()

const filters = reactive({
  search: '',
  is_active: '',
  page: 1,
})

const modalOpen = ref(false)
const editingId = ref(null)
const saving = ref(false)
const formError = ref('')
const fieldErrors = ref({})

const form = reactive({
  organization_name: '',
  contact_email: '',
  contact_phone: '',
  address: '',
  is_active: true,
})

const isEditMode = computed(() => Boolean(editingId.value))

let searchTimer = null
watch(
  () => filters.search,
  () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      loadOrganizations(1)
    }, 300)
  }
)

async function loadOrganizations(page = 1) {
  filters.page = page
  await store.fetchOrganizations({ ...filters, per_page: 10 })
}

function resetFilters() {
  Object.assign(filters, { search: '', is_active: '', page: 1 })
  loadOrganizations(1)
}

function openCreateModal() {
  editingId.value = null
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    organization_name: '',
    contact_email: '',
    contact_phone: '',
    address: '',
    is_active: true,
  })
  modalOpen.value = true
}

function openEditModal(org) {
  editingId.value = org.id
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    organization_name: org.organization_name,
    contact_email: org.contact_email || '',
    contact_phone: org.contact_phone || '',
    address: org.address || '',
    is_active: Boolean(org.is_active),
  })
  modalOpen.value = true
}

async function submitForm() {
  formError.value = ''
  fieldErrors.value = {}

  const validation = collectFieldErrors({
    organization_name: validateTextLength(form.organization_name, {
      required: true,
      min: 2,
      max: 180,
      label: 'Organization name',
    }),
    contact_email: validateEmail(form.contact_email, { required: false, label: 'Contact email' }),
    contact_phone: validatePhoneNumber(form.contact_phone, { required: false, label: 'Contact phone' }),
    address: validateTextLength(form.address, {
      required: false,
      max: 500,
      multiline: true,
      label: 'Address',
    }),
  })
  if (!validation.valid) {
    formError.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  saving.value = true
  try {
    const payload = {
      organization_name: sanitizeSingleLine(form.organization_name),
      contact_email: sanitizeEmail(form.contact_email) || null,
      contact_phone: normalizePhoneNumber(form.contact_phone) || null,
      address: sanitizeMultiLine(form.address) || null,
      is_active: Boolean(form.is_active),
    }
    if (isEditMode.value) {
      await store.updateOrganization(editingId.value, payload)
      toast.show('Organization updated successfully.')
    } else {
      await store.createOrganization(payload)
      toast.show('Organization created successfully.')
    }
    modalOpen.value = false
    await loadOrganizations(filters.page)
  } catch (err) {
    fieldErrors.value = err.response?.data?.errors || {}
    formError.value = err.response?.data?.message || 'Unable to save organization.'
  } finally {
    saving.value = false
  }
}

async function toggleStatus(org) {
  try {
    const res = await store.toggleOrganizationStatus(org.id, !org.is_active)
    toast.show(res.message || 'Organization status updated.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to update status.', 'error')
  }
}

onMounted(() => loadOrganizations(1))
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-slate-900">Customer Organizations Management</h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Manage B2B customer accounts, primary contacts, linked users, and support tickets.
          </p>
        </div>

        <button
          type="button"
          class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
          @click="openCreateModal"
        >
          + Add Organization
        </button>
      </div>

      <div class="rounded-xl border border-[#E2E8F0] bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-3">
          <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-slate-600">Search Organizations</label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Organization name, email, or phone..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-600">Status</label>
            <div class="mt-1 flex gap-2">
              <select
                v-model="filters.is_active"
                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
                @change="loadOrganizations(1)"
              >
                <option value="">All</option>
                <option value="true">Active</option>
                <option value="false">Inactive</option>
              </select>
              <button
                type="button"
                class="shrink-0 rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                @click="resetFilters"
              >
                Clear
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <LoadingSkeleton v-if="store.loading" variant="table" :rows="5" />

        <EmptyState
          v-else-if="!store.organizations.length"
          title="No customer organizations found"
          description="Register B2B client organizations to group corporate customer requesters and tickets."
          action-label="+ Add Organization"
          @action="openCreateModal"
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Organization</th>
                <th class="px-5 py-3.5">Contact Info</th>
                <th class="px-5 py-3.5">Users</th>
                <th class="px-5 py-3.5">Tickets</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr v-for="org in store.organizations" :key="org.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-900">{{ org.organization_name }}</p>
                  <p class="mt-0.5 text-xs text-slate-500">{{ org.address || '—' }}</p>
                </td>
                <td class="px-5 py-4 text-xs">
                  <p class="text-slate-700">{{ org.contact_email || '—' }}</p>
                  <p class="font-mono text-slate-500">{{ org.contact_phone || '—' }}</p>
                </td>
                <td class="px-5 py-4">
                  <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-xs text-[#2563EB]">
                    {{ org.users_count ?? 0 }}
                  </span>
                </td>
                <td class="px-5 py-4">
                  <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-700">
                    {{ org.tickets_count ?? 0 }}
                  </span>
                </td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                    :class="
                      org.is_active
                        ? 'bg-emerald-100 text-emerald-800'
                        : 'bg-slate-200 text-slate-600'
                    "
                  >
                    {{ org.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right">
                  <div class="flex justify-end gap-2">
                    <button
                      type="button"
                      class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      @click="openEditModal(org)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                      :class="
                        org.is_active
                          ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100'
                          : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                      "
                      @click="toggleStatus(org)"
                    >
                      {{ org.is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="store.organizationsMeta" @page-change="loadOrganizations" />
      </div>
    </div>

    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="modalOpen = false" />
      <div class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-4">
          <h3 class="text-lg font-bold text-slate-900">
            {{ isEditMode ? 'Edit Organization' : 'Add Organization' }}
          </h3>
          <button
            type="button"
            class="text-xs font-medium text-slate-500 hover:text-slate-900"
            @click="modalOpen = false"
          >
            Close
          </button>
        </div>

        <form class="mt-4 space-y-4" novalidate @submit.prevent="submitForm">
          <div
            v-if="formError"
            class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
          >
            {{ formError }}
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Organization Name *</label>
            <input
              v-model="form.organization_name"
              type="text"
              required
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
            <p v-if="fieldErrors.organization_name" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.organization_name[0] }}
            </p>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-medium text-slate-700">Contact Email</label>
              <input
                v-model="form.contact_email"
                type="email"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.contact_email" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.contact_email[0] }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">Contact Phone</label>
              <input
                v-model="form.contact_phone"
                type="text"
                placeholder="+25111... or +2519..."
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 font-mono text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.contact_phone" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.contact_phone[0] }}
              </p>
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Address</label>
            <textarea
              v-model="form.address"
              rows="2"
              maxlength="500"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
            <p v-if="fieldErrors.address" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.address[0] }}
            </p>
          </div>

          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
            <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-[#2563EB]" />
            Organization is active
          </label>

          <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="modalOpen = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              {{ saving ? 'Saving...' : isEditMode ? 'Update Organization' : 'Create Organization' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

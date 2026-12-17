<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import Pagination from '@/components/Pagination.vue'
import { useAdminManagementStore } from '@/stores/adminManagement'
import { useToastStore } from '@/stores/toast'
import { collectFieldErrors, sanitizeMultiLine, sanitizeSingleLine, validateTextLength } from '@/utils/validation'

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
  name: '',
  description: '',
  is_active: true,
})

const isEditMode = computed(() => Boolean(editingId.value))

let searchTimer = null
watch(
  () => filters.search,
  () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      loadCategories(1)
    }, 300)
  }
)

async function loadCategories(page = 1) {
  filters.page = page
  await store.fetchCategories({ ...filters, per_page: 10 })
}

function resetFilters() {
  Object.assign(filters, { search: '', is_active: '', page: 1 })
  loadCategories(1)
}

function openCreateModal() {
  editingId.value = null
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, { name: '', description: '', is_active: true })
  modalOpen.value = true
}

function openEditModal(category) {
  editingId.value = category.id
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    name: category.name,
    description: category.description || '',
    is_active: Boolean(category.is_active),
  })
  modalOpen.value = true
}

async function submitForm() {
  formError.value = ''
  fieldErrors.value = {}

  const validation = collectFieldErrors({
    name: validateTextLength(form.name, { required: true, min: 2, max: 100, label: 'Category name' }),
    description: validateTextLength(form.description, {
      required: false,
      max: 1000,
      multiline: true,
      label: 'Description',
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
      name: sanitizeSingleLine(form.name),
      description: sanitizeMultiLine(form.description) || null,
      is_active: Boolean(form.is_active),
    }
    if (isEditMode.value) {
      await store.updateCategory(editingId.value, payload)
      toast.show('Category updated successfully.')
    } else {
      await store.createCategory(payload)
      toast.show('Category created successfully.')
    }
    modalOpen.value = false
    await loadCategories(filters.page)
  } catch (err) {
    fieldErrors.value = err.response?.data?.errors || {}
    formError.value = err.response?.data?.message || 'Unable to save category.'
  } finally {
    saving.value = false
  }
}

async function toggleStatus(category) {
  try {
    const res = await store.toggleCategoryStatus(category.id, !category.is_active)
    toast.show(res.message || 'Category status updated.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to update status.', 'error')
  }
}

onMounted(() => loadCategories(1))
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-slate-900">Categories Management</h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Manage IT problem domains, linked ticket counts, and specialist coverage.
          </p>
        </div>

        <button
          type="button"
          class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
          @click="openCreateModal"
        >
          + Add Category
        </button>
      </div>

      <!-- Search & Filter -->
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-3">
          <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-slate-600">Search Categories</label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Name or description..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-600">Status</label>
            <div class="mt-1 flex gap-2">
              <select
                v-model="filters.is_active"
                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
                @change="loadCategories(1)"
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
          v-else-if="!store.categories.length"
          title="No categories found"
          description="Add a technical problem category to organize incoming tickets and agent expertise."
          action-label="+ Add Category"
          @action="openCreateModal"
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Category</th>
                <th class="px-5 py-3.5">Linked Tickets</th>
                <th class="px-5 py-3.5">Assigned Agents</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr v-for="cat in store.categories" :key="cat.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-900">{{ cat.name }}</p>
                  <p class="mt-0.5 text-xs text-slate-500">{{ cat.description || '—' }}</p>
                </td>
                <td class="px-5 py-4">
                  <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-700">
                    {{ cat.tickets_count ?? 0 }}
                  </span>
                </td>
                <td class="px-5 py-4">
                  <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-xs text-[#2563EB]">
                    {{ cat.agents_count ?? 0 }}
                  </span>
                </td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                    :class="
                      cat.is_active
                        ? 'bg-emerald-100 text-emerald-800'
                        : 'bg-slate-200 text-slate-600'
                    "
                  >
                    {{ cat.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right">
                  <div class="flex justify-end gap-2">
                    <button
                      type="button"
                      class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      @click="openEditModal(cat)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                      :class="
                        cat.is_active
                          ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100'
                          : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                      "
                      @click="toggleStatus(cat)"
                    >
                      {{ cat.is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="store.categoriesMeta" @page-change="loadCategories" />
      </div>
    </div>

    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="modalOpen = false" />
      <div class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-4">
          <h3 class="text-lg font-bold text-slate-900">
            {{ isEditMode ? 'Edit Category' : 'Add Category' }}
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
            <label class="block text-xs font-medium text-slate-700">Category Name *</label>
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
            <label class="block text-xs font-medium text-slate-700">Description</label>
            <textarea
              v-model="form.description"
              rows="3"
              maxlength="1000"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
            <p v-if="fieldErrors.description" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.description[0] }}
            </p>
          </div>

          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
            <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-[#2563EB]" />
            Active for ticket selection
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
              {{ saving ? 'Saving...' : isEditMode ? 'Update Category' : 'Create Category' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

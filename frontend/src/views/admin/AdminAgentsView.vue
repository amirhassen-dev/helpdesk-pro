<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import PasswordRequirementsHint from '@/components/PasswordRequirementsHint.vue'
import { useAdminAgentStore } from '@/stores/adminAgents'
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
  validateTextLength,
} from '@/utils/validation'

const route = useRoute()
const store = useAdminAgentStore()
const toast = useToastStore()

const modalOpen = ref(false)
const editingAgentId = ref(null)
const saving = ref(false)
const formError = ref('')
const fieldErrors = ref({})

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  specialization_title: '',
  skill_level: 'mid',
  max_active_tickets: 5,
  is_available: true,
  is_active: true,
  category_ids: [],
})

const isEditMode = computed(() => Boolean(editingAgentId.value))

onMounted(async () => {
  await Promise.all([store.fetchCategories(), store.fetchAgents()])
  if (route.query.create === '1') {
    openCreateModal()
  }
})

watch(
  () => route.query.create,
  (val) => {
    if (val === '1') {
      openCreateModal()
    }
  }
)

function agentInitials(name) {
  const parts = String(name || 'AG').trim().split(/\s+/).filter(Boolean)
  if (parts.length >= 2) return `${parts[0][0]}${parts[1][0]}`.toUpperCase()
  return String(name || 'AG').slice(0, 2).toUpperCase()
}

function openCreateModal() {
  editingAgentId.value = null
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    name: '',
    email: '',
    phone: '',
    password: '',
    specialization_title: '',
    skill_level: 'mid',
    max_active_tickets: 5,
    is_available: true,
    is_active: true,
    category_ids: [],
  })
  modalOpen.value = true
}

function openEditModal(agent) {
  editingAgentId.value = agent.id
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    name: agent.name,
    email: agent.email,
    phone: agent.phone || '',
    password: '',
    specialization_title: agent.agent_profile?.specialization_title || '',
    skill_level: agent.agent_profile?.skill_level || 'mid',
    max_active_tickets: agent.agent_profile?.max_active_tickets || 5,
    is_available: Boolean(agent.agent_profile?.is_available ?? true),
    is_active: Boolean(agent.is_active),
    category_ids: (agent.categories || []).map((c) => c.id),
  })
  modalOpen.value = true
}

async function submitForm() {
  formError.value = ''
  fieldErrors.value = {}

  const maxCap = Number(form.max_active_tickets)
  const validation = collectFieldErrors({
    name: validatePersonName(form.name, 'Full name'),
    email: validateEmail(form.email, { required: true, label: 'Email' }),
    phone: validatePhoneNumber(form.phone, { required: true, label: 'Phone number' }),
    password: validateStrongPassword(form.password, { required: !isEditMode.value }),
    specialization_title: validateTextLength(form.specialization_title, {
      required: true,
      min: 3,
      max: 100,
      label: 'Specialization title',
    }),
    max_active_tickets:
      Number.isInteger(maxCap) && maxCap >= 1 && maxCap <= 50
        ? null
        : 'Max active tickets must be between 1 and 50.',
    category_ids:
      Array.isArray(form.category_ids) && form.category_ids.length >= 1
        ? null
        : 'Please select at least one active problem category.',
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
    specialization_title: sanitizeSingleLine(form.specialization_title),
    skill_level: form.skill_level,
    max_active_tickets: maxCap,
    is_available: Boolean(form.is_available),
    category_ids: form.category_ids,
  }

  if (form.password) {
    payload.password = form.password
  }

  if (isEditMode.value) {
    payload.is_active = Boolean(form.is_active)
  }

  try {
    if (isEditMode.value) {
      await store.updateAgent(editingAgentId.value, payload)
      toast.show('Agent updated successfully.')
    } else {
      await store.createAgent(payload)
      toast.show('Agent created successfully.')
    }
    modalOpen.value = false
  } catch (err) {
    formError.value = err.response?.data?.message || 'Unable to save agent.'
    fieldErrors.value = err.response?.data?.errors || {}
  } finally {
    saving.value = false
  }
}

async function handleToggleAvailability(agent) {
  try {
    const nextValue = !agent.agent_profile?.is_available
    await store.toggleAvailability(agent.id, { is_available: nextValue })
    toast.show(
      `${agent.name} is now ${nextValue ? 'available' : 'unavailable'} for assignment.`
    )
  } catch (err) {
    toast.show(err.response?.data?.message || 'Failed to update availability.', 'error')
  }
}

function workloadPercent(agent) {
  const max = agent.agent_profile?.max_active_tickets || 1
  return Math.min(100, Math.round((agent.active_tickets_count / max) * 100))
}

function workloadBarClass(agent) {
  const pct = workloadPercent(agent)
  if (pct >= 100) return 'bg-red-500'
  if (pct >= 75) return 'bg-amber-500'
  return 'bg-[#2563EB]'
}

function skillBadgeClass(level) {
  if (level === 'senior') return 'bg-emerald-50 text-emerald-700 ring-emerald-200'
  if (level === 'mid') return 'bg-blue-50 text-[#2563EB] ring-blue-200'
  return 'bg-slate-100 text-slate-700 ring-slate-200'
}
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Agent Management</h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Manage support specialists, problem category capabilities, and active workloads.
          </p>
        </div>

        <button
          type="button"
          class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
          @click="openCreateModal"
        >
          + Add Agent
        </button>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <LoadingSkeleton v-if="store.loading" variant="table" :rows="5" />

        <EmptyState
          v-else-if="!store.agents.length"
          title="No support agents onboarded yet"
          description="Add your first specialist with problem categories and workload capacity limits."
          action-label="+ Add Agent"
          @action="openCreateModal"
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Agent</th>
                <th class="px-5 py-3.5">Specialization &amp; Level</th>
                <th class="px-5 py-3.5">Problem Categories</th>
                <th class="px-5 py-3.5">Workload</th>
                <th class="px-5 py-3.5">Availability</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
              <tr v-for="agent in store.agents" :key="agent.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4">
                  <div class="flex items-center gap-3">
                    <div
                      class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600/10 font-mono text-xs font-bold text-blue-700 ring-1 ring-blue-200"
                    >
                      {{ agentInitials(agent.name) }}
                    </div>
                    <div>
                      <p class="font-semibold text-slate-900">{{ agent.name }}</p>
                      <p class="text-xs text-slate-500">{{ agent.email }}</p>
                      <p class="font-mono text-[11px] text-slate-400">{{ agent.phone }}</p>
                    </div>
                  </div>
                </td>

                <td class="px-5 py-4">
                  <p class="font-medium text-slate-800">
                    {{ agent.agent_profile?.specialization_title || 'Unassigned Role' }}
                  </p>
                  <span
                    class="mt-1 inline-flex rounded-full px-2 py-0.5 font-mono text-[11px] font-medium uppercase ring-1"
                    :class="skillBadgeClass(agent.agent_profile?.skill_level)"
                  >
                    {{ agent.agent_profile?.skill_level || 'mid' }}
                  </span>
                </td>

                <td class="px-5 py-4">
                  <div class="flex max-w-xs flex-wrap gap-1.5">
                    <span
                      v-for="cat in agent.categories"
                      :key="cat.id"
                      class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-[#2563EB] ring-1 ring-blue-200"
                    >
                      {{ cat.name }}
                    </span>
                    <span
                      v-if="!agent.categories?.length"
                      class="text-xs text-slate-400 italic"
                    >
                      No categories
                    </span>
                  </div>
                </td>

                <td class="px-5 py-4">
                  <div class="w-36">
                    <div class="flex items-center justify-between text-xs">
                      <span class="font-mono font-semibold text-slate-800">
                        {{ agent.active_tickets_count }} /
                        {{ agent.agent_profile?.max_active_tickets ?? 5 }}
                      </span>
                      <span class="text-[11px] text-slate-500">active</span>
                    </div>
                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                      <div
                        class="h-full rounded-full transition-all"
                        :class="workloadBarClass(agent)"
                        :style="{ width: `${workloadPercent(agent)}%` }"
                      />
                    </div>
                  </div>
                </td>

                <td class="px-5 py-4">
                  <div class="flex items-center gap-2.5">
                    <button
                      type="button"
                      role="switch"
                      :aria-checked="Boolean(agent.agent_profile?.is_available)"
                      class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors"
                      :class="agent.agent_profile?.is_available ? 'bg-[#2563EB]' : 'bg-slate-300'"
                      @click="handleToggleAvailability(agent)"
                    >
                      <span
                        class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition"
                        :class="agent.agent_profile?.is_available ? 'translate-x-4' : 'translate-x-0'"
                      />
                    </button>
                    <span class="text-xs font-medium text-slate-700">
                      {{ agent.agent_profile?.is_available ? 'Available' : 'Unavailable' }}
                    </span>
                  </div>
                  <p v-if="!agent.is_active" class="mt-1 text-[11px] font-medium text-red-600">
                    Account Disabled
                  </p>
                </td>

                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    @click="openEditModal(agent)"
                  >
                    Edit
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Add / Edit Agent Modal -->
    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="modalOpen = false" />
      <div
        class="relative z-10 max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-[#E2E8F0] bg-white shadow-xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <h3 class="text-base font-bold text-slate-900">
            {{ isEditMode ? 'Edit Support Agent' : 'Add New Support Agent' }}
          </h3>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100 hover:text-slate-700"
            @click="modalOpen = false"
          >
            ✕
          </button>
        </div>

        <form class="space-y-4 p-6" novalidate @submit.prevent="submitForm">
          <div
            v-if="formError"
            class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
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
                placeholder="Enter full name"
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
                placeholder="agent@company.com"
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
                type="tel"
                required
                placeholder="+2519..."
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.phone" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.phone[0] }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">
                {{ isEditMode ? 'Password (leave blank to keep)' : 'Password *' }}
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
          </div>

          <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-1">
              <label class="block text-xs font-medium text-slate-700">
                Specialization Title *
              </label>
              <input
                v-model="form.specialization_title"
                type="text"
                required
                placeholder="Network Technician"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.specialization_title" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.specialization_title[0] }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">Skill Level *</label>
              <select
                v-model="form.skill_level"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              >
                <option value="junior">Junior</option>
                <option value="mid">Mid</option>
                <option value="senior">Senior</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700">Max Active Tickets *</label>
              <input
                v-model="form.max_active_tickets"
                type="number"
                min="1"
                max="50"
                required
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.max_active_tickets" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.max_active_tickets[0] }}
              </p>
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">
              Assigned Problem Categories *
            </label>
            <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
              <label
                v-for="cat in store.categories"
                :key="cat.id"
                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs transition"
                :class="
                  form.category_ids.includes(cat.id)
                    ? 'border-[#2563EB] bg-blue-50 text-[#2563EB] font-semibold'
                    : 'border-[#E2E8F0] bg-white text-slate-700 hover:bg-slate-50'
                "
              >
                <input
                  v-model="form.category_ids"
                  type="checkbox"
                  :value="cat.id"
                  class="rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]"
                />
                <span>{{ cat.name }}</span>
              </label>
            </div>
            <p v-if="fieldErrors.category_ids" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.category_ids[0] }}
            </p>
          </div>

          <div v-if="isEditMode" class="flex flex-wrap gap-6 pt-1">
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
              <input v-model="form.is_available" type="checkbox" class="rounded text-[#2563EB]" />
              Available for Smart Assignment
            </label>
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
              <input v-model="form.is_active" type="checkbox" class="rounded text-[#2563EB]" />
              Account Active
            </label>
          </div>

          <div class="flex justify-end gap-2.5 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
              @click="modalOpen = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              {{ saving ? 'Saving...' : isEditMode ? 'Update Agent' : 'Create Agent' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

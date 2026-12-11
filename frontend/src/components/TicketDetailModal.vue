<script setup>
import { reactive, ref, watch } from 'vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'

const props = defineProps({
  ticketId: { type: Number, default: null },
  categories: { type: Array, default: () => [] },
})

const emit = defineEmits(['close', 'updated'])

const auth = useAuthStore()
const ticketStore = useTicketStore()
const toast = useToastStore()

const loading = ref(false)
const saving = ref(false)
const editing = ref(false)
const ticket = ref(null)
const errorMessage = ref('')

const editForm = reactive({
  title: '',
  description: '',
  category_id: '',
  priority: 'medium',
  contact_phone: '',
  preferred_support_method: 'no_preference',
})

watch(
  () => props.ticketId,
  async (id) => {
    editing.value = false
    errorMessage.value = ''
    if (!id) {
      ticket.value = null
      return
    }
    loading.value = true
    try {
      ticket.value = await ticketStore.fetchTicket(id)
      syncEditForm(ticket.value)
    } catch (err) {
      errorMessage.value = err.response?.data?.message || 'Unable to load ticket details.'
    } finally {
      loading.value = false
    }
  },
  { immediate: true }
)

function syncEditForm(t) {
  if (!t) return
  editForm.title = t.title
  editForm.description = t.description
  editForm.category_id = t.category_id
  editForm.priority = t.priority
  editForm.contact_phone = t.contact_phone
  editForm.preferred_support_method = t.preferred_support_method || 'no_preference'
}

const canEditOpenTicket = () => {
  if (!ticket.value) return false
  if (auth.role === 'admin') return true
  return (
    auth.role === 'requester' &&
    ticket.value.requester_id === auth.user?.id &&
    ticket.value.status === 'open'
  )
}

async function saveEdit() {
  saving.value = true
  errorMessage.value = ''
  try {
    const res = await ticketStore.updateTicket(ticket.value.id, { ...editForm })
    ticket.value = res.data
    editing.value = false
    toast.show('Ticket updated successfully.')
    emit('updated', res.data)
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to update ticket.'
  } finally {
    saving.value = false
  }
}

function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString()
}
</script>

<template>
  <div v-if="ticketId" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-900/45" @click="emit('close')" />
    <div
      class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-[#E2E8F0] bg-white shadow-xl"
    >
      <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
        <div>
          <p class="font-mono text-xs font-semibold text-[#2563EB]">
            {{ ticket?.ticket_number || 'Loading...' }}
          </p>
          <h3 class="mt-0.5 text-base font-bold text-slate-900">
            {{ ticket?.title || 'Ticket Details' }}
          </h3>
        </div>
        <div class="flex items-center gap-2">
          <button
            v-if="canEditOpenTicket() && !editing"
            type="button"
            class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
            @click="editing = true"
          >
            Edit Ticket
          </button>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100 hover:text-slate-700"
            @click="emit('close')"
          >
            ✕
          </button>
        </div>
      </div>

      <div class="p-6">
        <div v-if="loading" class="py-8 text-center text-sm text-slate-500">
          Loading ticket details...
        </div>

        <div
          v-else-if="errorMessage"
          class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form v-if="ticket && editing" class="space-y-4" @submit.prevent="saveEdit">
          <div>
            <label class="block text-xs font-medium text-slate-700">Title</label>
            <input
              v-model="editForm.title"
              type="text"
              required
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            />
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-medium text-slate-700">Category</label>
              <select
                v-model="editForm.category_id"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
              >
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700">Priority</label>
              <select
                v-model="editForm.priority"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
              >
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-medium text-slate-700">Contact Phone</label>
              <input
                v-model="editForm.contact_phone"
                type="tel"
                required
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700">Preferred Method</label>
              <select
                v-model="editForm.preferred_support_method"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
              >
                <option value="no_preference">No Preference</option>
                <option value="remote">Remote</option>
                <option value="physical">Physical</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-700">Description</label>
            <textarea
              v-model="editForm.description"
              rows="4"
              required
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>
          <div class="flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="editing = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              {{ saving ? 'Saving...' : 'Save Changes' }}
            </button>
          </div>
        </form>

        <div v-else-if="ticket" class="space-y-5">
          <div class="flex flex-wrap items-center gap-2">
            <StatusBadge :status="ticket.status" />
            <PriorityBadge :priority="ticket.priority" />
            <span
              class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-700 uppercase"
            >
              {{ ticket.ticket_scope }}
            </span>
            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-[#2563EB]">
              {{ ticket.category?.name }}
            </span>
          </div>

          <div class="rounded-lg border border-[#E2E8F0] bg-slate-50 p-4 text-sm text-slate-700">
            {{ ticket.description }}
          </div>

          <div class="grid gap-3 text-xs sm:grid-cols-2">
            <div class="rounded-lg border border-[#E2E8F0] p-3">
              <p class="font-semibold text-slate-500 uppercase">Requester</p>
              <p class="mt-1 font-medium text-slate-900">{{ ticket.requester?.name }}</p>
              <p class="font-mono text-slate-600">{{ ticket.contact_phone }}</p>
            </div>
            <div class="rounded-lg border border-[#E2E8F0] p-3">
              <p class="font-semibold text-slate-500 uppercase">Assigned Agent</p>
              <p class="mt-1 font-medium text-slate-900">
                {{ ticket.agent?.name || 'Unassigned' }}
              </p>
              <p v-if="ticket.agent?.agent_profile" class="text-slate-600">
                {{ ticket.agent.agent_profile.specialization_title }}
              </p>
            </div>
          </div>

          <div v-if="ticket.histories?.length">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              Status History
            </h4>
            <ul class="mt-2 space-y-2">
              <li
                v-for="item in ticket.histories"
                :key="item.id"
                class="flex items-start justify-between gap-3 rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs"
              >
                <div>
                  <span class="font-semibold text-slate-900 uppercase">
                    {{ item.old_status ? `${item.old_status} → ` : '' }}{{ item.new_status }}
                  </span>
                  <p v-if="item.note" class="mt-0.5 text-slate-600">{{ item.note }}</p>
                  <p class="mt-0.5 text-[11px] text-slate-400">
                    by {{ item.changed_by?.name || 'System' }}
                  </p>
                </div>
                <span class="font-mono text-[11px] text-slate-400">
                  {{ formatDate(item.created_at) }}
                </span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

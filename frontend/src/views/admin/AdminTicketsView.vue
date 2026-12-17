<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import Pagination from '@/components/Pagination.vue'
import PaymentStatusBadge from '@/components/PaymentStatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SearchFilter from '@/components/SearchFilter.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import TicketDetailModal from '@/components/TicketDetailModal.vue'
import { useAdminAgentStore } from '@/stores/adminAgents'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'
import { sanitizeMultiLine, validateTextLength } from '@/utils/validation'

const route = useRoute()
const ticketStore = useTicketStore()
const agentStore = useAdminAgentStore()
const toast = useToastStore()

const selectedTicketId = ref(null)

// Smart Assign modal state
const assignModalTicket = ref(null)
const matchingLoading = ref(false)
const recommendedAgents = ref([])
const otherAgents = ref([])
const selectedAgentId = ref(null)
const assignNote = ref('')
const assigning = ref(false)
const assignError = ref('')

const filters = reactive({
  search: '',
  ticket_scope: '',
  status: '',
  payment_status: '',
  priority: '',
  category_id: '',
  unassigned: false,
  from_date: '',
  to_date: '',
  page: 1,
})

async function loadTickets(page = 1) {
  filters.page = page
  await ticketStore.fetchTickets({
    ...filters,
    unassigned: filters.unassigned ? 'true' : '',
  })
}

function resetFilters() {
  Object.assign(filters, {
    search: '',
    ticket_scope: '',
    status: '',
    payment_status: '',
    priority: '',
    category_id: '',
    unassigned: false,
    from_date: '',
    to_date: '',
    page: 1,
  })
  loadTickets(1)
}

async function openAssignModal(ticket) {
  assignModalTicket.value = ticket
  selectedAgentId.value = ticket.agent_id || null
  assignNote.value = ''
  assignError.value = ''
  matchingLoading.value = true
  recommendedAgents.value = []
  otherAgents.value = []

  try {
    const data = await agentStore.fetchMatchingAgents(ticket.category_id)
    recommendedAgents.value = data.recommended || []
    otherAgents.value = data.others || []
  } catch (err) {
    assignError.value = err.response?.data?.message || 'Unable to load matching agents.'
  } finally {
    matchingLoading.value = false
  }
}

async function confirmAssignment() {
  if (!selectedAgentId.value || !assignModalTicket.value) return
  assignError.value = ''

  const noteErr = validateTextLength(assignNote.value, {
    required: false,
    max: 1000,
    multiline: true,
    label: 'Assignment note',
  })
  if (noteErr) {
    assignError.value = noteErr
    return
  }

  assigning.value = true

  try {
    const res = await ticketStore.assignTicket(assignModalTicket.value.id, {
      agent_id: selectedAgentId.value,
      note: sanitizeMultiLine(assignNote.value) || null,
    })
    toast.show(
      `${assignModalTicket.value.ticket_number} assigned to ${res.data?.agent?.name || 'Agent'}.`
    )
    assignModalTicket.value = null
    await loadTickets(filters.page)
  } catch (err) {
    assignError.value = err.response?.data?.message || 'Failed to assign ticket.'
  } finally {
    assigning.value = false
  }
}

watch(
  () => route.query.search,
  (val) => {
    if (typeof val === 'string' && val !== filters.search) {
      filters.search = val
      loadTickets(1)
    }
  }
)

onMounted(async () => {
  if (typeof route.query.search === 'string') {
    filters.search = route.query.search
  }
  if (route.query.unassigned === 'true') {
    filters.unassigned = true
  }
  await Promise.all([agentStore.fetchCategories(), loadTickets(1)])
  if (route.query.assign) {
    const assignId = Number(route.query.assign)
    const found =
      ticketStore.tickets.find((t) => t.id === assignId) ||
      (await ticketStore.fetchTicket(assignId).catch(() => null))
    if (found) {
      await openAssignModal(found)
    }
  }
})

function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString()
}
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">
          All Tickets &amp; Smart Assignment
        </h2>
        <p class="mt-0.5 text-sm text-slate-600">
          Review incoming tickets across Internal and External scopes and match them to qualified
          specialists.
        </p>
      </div>

      <SearchFilter
        v-model:search="filters.search"
        v-model:scope="filters.ticket_scope"
        v-model:status="filters.status"
        v-model:payment-status="filters.payment_status"
        v-model:priority="filters.priority"
        v-model:category-id="filters.category_id"
        v-model:unassigned="filters.unassigned"
        v-model:from-date="filters.from_date"
        v-model:to-date="filters.to_date"
        :categories="agentStore.categories"
        :show-scope="true"
        :show-unassigned="true"
        @apply="loadTickets(1)"
        @reset="resetFilters"
      />

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <LoadingSkeleton v-if="ticketStore.loading" variant="table" :rows="6" />

        <EmptyState
          v-else-if="!ticketStore.tickets.length"
          title="No tickets match your filters"
          description="Try clearing search filters or check a different status."
          action-label="Clear Filters"
          @action="resetFilters"
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Ticket #</th>
                <th class="px-5 py-3.5">Title &amp; Requester</th>
                <th class="px-5 py-3.5">Scope</th>
                <th class="px-5 py-3.5">Category</th>
                <th class="px-5 py-3.5">Priority</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5">Payment Gate</th>
                <th class="px-5 py-3.5">Assigned Agent</th>
                <th class="px-5 py-3.5">Created</th>
                <th class="px-5 py-3.5 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
              <tr v-for="ticket in ticketStore.tickets" :key="ticket.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4">
                  <button
                    type="button"
                    class="font-mono text-xs font-semibold text-[#2563EB] hover:underline"
                    @click="selectedTicketId = ticket.id"
                  >
                    {{ ticket.ticket_number }}
                  </button>
                </td>
                <td class="px-5 py-4">
                  <p class="font-medium text-slate-900">{{ ticket.title }}</p>
                  <p class="text-xs text-slate-500">
                    {{ ticket.requester?.name }} ·
                    <span class="font-mono">{{ ticket.contact_phone }}</span>
                  </p>
                </td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-0.5 font-mono text-[11px] font-medium uppercase"
                    :class="
                      ticket.ticket_scope === 'internal'
                        ? 'bg-slate-100 text-slate-700'
                        : 'bg-indigo-50 text-indigo-700'
                    "
                  >
                    {{ ticket.ticket_scope }}
                  </span>
                </td>
                <td class="px-5 py-4 text-xs text-slate-700">{{ ticket.category?.name }}</td>
                <td class="px-5 py-4">
                  <PriorityBadge :priority="ticket.priority" />
                </td>
                <td class="px-5 py-4">
                  <StatusBadge :status="ticket.status" />
                </td>
                <td class="px-5 py-4">
                  <PaymentStatusBadge :status="ticket.payment_status" />
                </td>
                <td class="px-5 py-4 text-xs text-slate-700">
                  {{ ticket.agent?.name || 'Unassigned' }}
                </td>
                <td class="px-5 py-4 font-mono text-xs text-slate-500">
                  {{ formatDate(ticket.created_at) }}
                </td>
                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700"
                    @click="openAssignModal(ticket)"
                  >
                    {{ ticket.agent_id ? 'Reassign' : 'Assign' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="ticketStore.meta" @page-change="loadTickets" />
      </div>
    </div>

    <!-- Smart Assignment Modal -->
    <div v-if="assignModalTicket" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="assignModalTicket = null" />
      <div
        class="relative z-10 max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-[#E2E8F0] bg-white shadow-xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <div>
            <p class="font-mono text-xs font-semibold text-[#2563EB]">
              Smart Assignment · {{ assignModalTicket.ticket_number }}
            </p>
            <h3 class="mt-0.5 text-base font-bold text-slate-900">
              {{ assignModalTicket.title }}
            </h3>
            <p class="mt-0.5 text-xs text-slate-500">
              Category:
              <span class="font-semibold text-slate-800">{{
                assignModalTicket.category?.name
              }}</span>
            </p>
          </div>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100 hover:text-slate-700"
            @click="assignModalTicket = null"
          >
            ✕
          </button>
        </div>

        <div class="space-y-5 p-6">
          <div
            v-if="assignError"
            class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
          >
            {{ assignError }}
          </div>

          <div v-if="matchingLoading" class="py-8 text-center text-sm text-slate-500">
            Matching qualified agents for {{ assignModalTicket.category?.name }}...
          </div>

          <template v-else>
            <!-- Recommended Agents -->
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                  Recommended Agents (Matches Category)
                </h4>
                <span
                  class="rounded-full bg-emerald-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-emerald-800"
                >
                  Sorted by Lowest Load
                </span>
              </div>

              <div
                v-if="!recommendedAgents.length"
                class="mt-2 rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-500"
              >
                No available agents currently match this exact category. Select an agent below.
              </div>

              <div v-else class="mt-2.5 space-y-2">
                <label
                  v-for="agent in recommendedAgents"
                  :key="agent.id"
                  class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3.5 transition"
                  :class="
                    selectedAgentId === agent.id
                      ? 'border-blue-600 bg-blue-50/80 ring-1 ring-blue-600'
                      : 'border-emerald-200 bg-white hover:border-blue-300'
                  "
                >
                  <div class="flex items-center gap-3">
                    <input
                      v-model="selectedAgentId"
                      type="radio"
                      :value="agent.id"
                      class="text-[#2563EB]"
                    />
                    <div>
                      <p class="text-sm font-semibold text-slate-900">{{ agent.name }}</p>
                      <p class="text-xs text-slate-600">
                        {{ agent.agent_profile?.specialization_title }} ·
                        <span class="font-mono uppercase">{{
                          agent.agent_profile?.skill_level
                        }}</span>
                      </p>
                    </div>
                  </div>

                  <div class="text-right">
                    <span
                      class="inline-flex rounded-full px-2.5 py-0.5 font-mono text-xs font-semibold"
                      :class="
                        agent.is_overloaded
                          ? 'bg-red-50 text-red-700'
                          : 'bg-emerald-50 text-emerald-700'
                      "
                    >
                      {{ agent.active_tickets_count }} /
                      {{ agent.agent_profile?.max_active_tickets ?? 5 }} active
                    </span>
                  </div>
                </label>
              </div>
            </div>

            <!-- Other Active Agents -->
            <div v-if="otherAgents.length">
              <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Other Active Agents
              </h4>
              <div class="mt-2 space-y-2">
                <label
                  v-for="agent in otherAgents"
                  :key="agent.id"
                  class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3 transition"
                  :class="
                    selectedAgentId === agent.id
                      ? 'border-[#2563EB] bg-blue-50/60 ring-1 ring-[#2563EB]'
                      : 'border-[#E2E8F0] bg-white hover:bg-slate-50'
                  "
                >
                  <div class="flex items-center gap-3">
                    <input
                      v-model="selectedAgentId"
                      type="radio"
                      :value="agent.id"
                      class="text-[#2563EB]"
                    />
                    <div>
                      <p class="text-sm font-medium text-slate-900">
                        {{ agent.name }}
                        <span
                          v-if="!agent.agent_profile?.is_available"
                          class="ml-1.5 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-800"
                        >
                          Unavailable
                        </span>
                      </p>
                      <p class="text-xs text-slate-500">
                        {{ agent.agent_profile?.specialization_title }} ·
                        <span class="font-mono uppercase">{{
                          agent.agent_profile?.skill_level
                        }}</span>
                      </p>
                    </div>
                  </div>

                  <span class="font-mono text-xs text-slate-600">
                    {{ agent.active_tickets_count }} /
                    {{ agent.agent_profile?.max_active_tickets ?? 5 }} active
                  </span>
                </label>
              </div>
            </div>

            <div>
              <label for="assign-note" class="block text-xs font-medium text-slate-700">
                Assignment Note (Optional)
              </label>
              <textarea
                id="assign-note"
                v-model="assignNote"
                rows="2"
                placeholder="Instructions or priority context for the assigned technician..."
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
            </div>

            <div class="flex justify-end gap-2.5 border-t border-[#E2E8F0] pt-4">
              <button
                type="button"
                class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                @click="assignModalTicket = null"
              >
                Cancel
              </button>
              <button
                type="button"
                :disabled="!selectedAgentId || assigning"
                class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                @click="confirmAssignment"
              >
                {{ assigning ? 'Assigning...' : 'Confirm Assignment' }}
              </button>
            </div>
          </template>
        </div>
      </div>
    </div>

    <TicketDetailModal
      :ticket-id="selectedTicketId"
      :categories="agentStore.categories"
      @close="selectedTicketId = null"
      @updated="loadTickets(filters.page)"
    />
  </AppShell>
</template>

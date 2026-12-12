<script setup>
import { onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import Pagination from '@/components/Pagination.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SearchFilter from '@/components/SearchFilter.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useTicketStore } from '@/stores/tickets'

const router = useRouter()
const ticketStore = useTicketStore()

const filters = reactive({
  search: '',
  status: '',
  payment_status: '',
  priority: '',
  category_id: '',
  from_date: '',
  to_date: '',
  sort: 'priority',
  page: 1,
})

async function loadTickets(page = 1) {
  filters.page = page
  await ticketStore.fetchTickets({ ...filters })
}

function resetFilters() {
  Object.assign(filters, {
    search: '',
    status: '',
    payment_status: '',
    priority: '',
    category_id: '',
    from_date: '',
    to_date: '',
    sort: 'priority',
    page: 1,
  })
  loadTickets(1)
}

function openWorkspace(ticket) {
  router.push(`/agent/tickets/${ticket.id}`)
}

onMounted(async () => {
  await Promise.all([ticketStore.fetchActiveCategories(), loadTickets(1)])
})
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Assigned Tickets</h2>
        <p class="mt-0.5 text-sm text-slate-600">
          Tickets assigned to you, prioritized with Critical issues first. Open any row to log
          calls, diagnose, or schedule a visit.
        </p>
      </div>

      <SearchFilter
        v-model:search="filters.search"
        v-model:status="filters.status"
        v-model:payment-status="filters.payment_status"
        v-model:priority="filters.priority"
        v-model:category-id="filters.category_id"
        v-model:from-date="filters.from_date"
        v-model:to-date="filters.to_date"
        :categories="ticketStore.categories"
        @apply="loadTickets(1)"
        @reset="resetFilters"
      />

      <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
        <div v-if="ticketStore.loading" class="p-8 text-center text-sm text-slate-500">
          Loading assigned tickets...
        </div>

        <div v-else-if="!ticketStore.tickets.length" class="p-8 text-center text-sm text-slate-500">
          No assigned tickets match your current filters.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Ticket #</th>
                <th class="px-5 py-3.5">Title</th>
                <th class="px-5 py-3.5">Requester &amp; Phone</th>
                <th class="px-5 py-3.5">Scope</th>
                <th class="px-5 py-3.5">Category</th>
                <th class="px-5 py-3.5">Priority</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Workspace</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr
                v-for="ticket in ticketStore.tickets"
                :key="ticket.id"
                class="cursor-pointer hover:bg-slate-50/80"
                @click="openWorkspace(ticket)"
              >
                <td class="px-5 py-4 font-mono text-xs font-semibold text-[#2563EB]">
                  {{ ticket.ticket_number }}
                </td>
                <td class="px-5 py-4 font-medium text-slate-900">{{ ticket.title }}</td>
                <td class="px-5 py-4">
                  <p class="text-xs font-medium text-slate-900">{{ ticket.requester?.name }}</p>
                  <p class="font-mono text-xs text-slate-500">{{ ticket.contact_phone }}</p>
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
                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                    @click.stop="openWorkspace(ticket)"
                  >
                    Open
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="ticketStore.meta" @page-change="loadTickets" />
      </div>
    </div>
  </AppShell>
</template>

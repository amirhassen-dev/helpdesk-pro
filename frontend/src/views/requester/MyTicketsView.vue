<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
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
    page: 1,
  })
  loadTickets(1)
}

onMounted(async () => {
  await Promise.all([ticketStore.fetchActiveCategories(), loadTickets(1)])
})

function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString()
}
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-slate-900">My Tickets</h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Track status, assigned specialists, appointments, and updates across your tickets.
          </p>
        </div>

        <RouterLink
          to="/requester/tickets/create"
          class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
        >
          + Create Ticket
        </RouterLink>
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
          Loading your tickets...
        </div>

        <div v-else-if="!ticketStore.tickets.length" class="p-8 text-center text-sm text-slate-500">
          No tickets match your current filters.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Ticket #</th>
                <th class="px-5 py-3.5">Title</th>
                <th class="px-5 py-3.5">Category</th>
                <th class="px-5 py-3.5">Priority</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5">Assigned Agent</th>
                <th class="px-5 py-3.5">Created</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr
                v-for="ticket in ticketStore.tickets"
                :key="ticket.id"
                class="cursor-pointer hover:bg-slate-50/80"
                @click="router.push(`/requester/tickets/${ticket.id}`)"
              >
                <td class="px-5 py-4 font-mono text-xs font-semibold text-[#2563EB]">
                  {{ ticket.ticket_number }}
                </td>
                <td class="px-5 py-4 font-medium text-slate-900">{{ ticket.title }}</td>
                <td class="px-5 py-4 text-xs text-slate-600">{{ ticket.category?.name }}</td>
                <td class="px-5 py-4">
                  <PriorityBadge :priority="ticket.priority" />
                </td>
                <td class="px-5 py-4">
                  <StatusBadge :status="ticket.status" />
                </td>
                <td class="px-5 py-4 text-xs text-slate-700">
                  {{ ticket.agent?.name || 'Unassigned' }}
                </td>
                <td class="px-5 py-4 font-mono text-xs text-slate-500">
                  {{ formatDate(ticket.created_at) }}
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

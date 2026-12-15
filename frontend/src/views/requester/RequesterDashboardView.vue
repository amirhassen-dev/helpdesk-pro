<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import PaymentStatusBadge from '@/components/PaymentStatusBadge.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboards'

const router = useRouter()
const auth = useAuthStore()
const dashboardStore = useDashboardStore()

const data = computed(() => dashboardStore.requesterData)
const kpis = computed(() => data.value?.kpis || {})

function actionReason(ticket) {
  if ((ticket.pending_customer_quotations_count || 0) > 0) {
    return 'Quotation awaiting your approval'
  }
  if (ticket.payment_status === 'rejected') {
    return 'Payment proof rejected — re-submission required'
  }
  return 'Upfront payment proof required'
}

function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString()
}

onMounted(() => {
  dashboardStore.fetchRequesterDashboard()
})
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <!-- Page Header / Welcome Card -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-blue-600">
              Requester Portal · {{ auth.userType }}
            </p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
              Welcome, {{ auth.user?.name }}
            </h2>
            <p class="mt-1 text-sm text-slate-600">
              Submit technical issues, review quotations, and track support progress in real time.
            </p>
          </div>

          <div class="flex flex-wrap gap-2.5">
            <RouterLink
              to="/requester/tickets"
              class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
            >
              View All Tickets
            </RouterLink>
            <RouterLink
              to="/requester/tickets/create"
              class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
            >
              + New Ticket
            </RouterLink>
          </div>
        </div>

        <div
          v-if="auth.user?.customer_organization"
          class="mt-4 inline-flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-700"
        >
          <span class="font-semibold text-slate-900">
            {{ auth.user.customer_organization.organization_name }}
          </span>
          <span v-if="auth.user.customer_organization.address" class="text-slate-500">
            · {{ auth.user.customer_organization.address }}
          </span>
        </div>
      </div>

      <LoadingSkeleton v-if="dashboardStore.loading && !data" variant="kpis" :rows="4" />

      <template v-else-if="data">
        <!-- 4 KPI Cards with Icon Badges -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                My Total Tickets
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
              {{ kpis.my_total_tickets ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">All submitted requests</p>
          </div>

          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Open / In Progress
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <circle cx="12" cy="12" r="10" />
                  <polyline points="12 6 12 12 16 14" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-blue-600">
              {{ kpis.open_or_in_progress ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Currently active tickets</p>
          </div>

          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Pending Approval / Payment
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                  <line x1="12" x2="12" y1="9" y2="13" />
                  <line x1="12" x2="12.01" y1="17" y2="17" />
                </svg>
              </div>
            </div>
            <p
              class="mt-2 font-mono text-2xl font-bold"
              :class="(kpis.pending_action_count || 0) > 0 ? 'text-amber-600' : 'text-slate-900'"
            >
              {{ kpis.pending_action_count ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Awaiting your confirmation</p>
          </div>

          <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                Resolved
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                  <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-emerald-800">
              {{ kpis.resolved_or_closed ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-emerald-700">Resolved or closed tickets</p>
          </div>
        </div>

        <!-- Conditional Action Required Alert Banner (Left-Accented) -->
        <div
          v-if="data.action_required_tickets?.length"
          class="rounded-xl border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/80 p-5 shadow-sm"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <p class="font-mono text-xs font-bold uppercase tracking-wider text-amber-800">
                Action Required · {{ data.action_required_tickets.length }} Ticket(s)
              </p>
              <h3 class="mt-0.5 text-base font-semibold text-amber-950">
                Quotations or upfront payments need your review
              </h3>
            </div>
          </div>

          <ul class="mt-4 space-y-2.5">
            <li
              v-for="ticket in data.action_required_tickets"
              :key="ticket.id"
              class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-white px-4 py-3"
            >
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-mono text-xs font-bold text-blue-600">
                    {{ ticket.ticket_number }}
                  </span>
                  <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                    {{ actionReason(ticket) }}
                  </span>
                </div>
                <p class="mt-1 text-sm font-medium text-slate-900">{{ ticket.title }}</p>
              </div>

              <RouterLink
                :to="`/requester/tickets/${ticket.id}`"
                class="rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
              >
                Review Now →
              </RouterLink>
            </li>
          </ul>
        </div>

        <!-- Recent Tickets Table -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
              <h3 class="text-base font-semibold text-slate-900">Recent Tickets</h3>
              <p class="mt-0.5 text-xs text-slate-500">Your 5 most recently submitted requests.</p>
            </div>
            <RouterLink
              to="/requester/tickets/create"
              class="rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
            >
              + New Ticket
            </RouterLink>
          </div>

          <EmptyState
            v-if="!data.recent_tickets?.length"
            title="No tickets submitted yet"
            description="Report an IT or equipment issue to get matched with a support specialist."
            action-label="+ Create First Ticket"
            action-to="/requester/tickets/create"
          />

          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
              <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-3.5">Ticket #</th>
                  <th class="px-5 py-3.5">Title</th>
                  <th class="px-5 py-3.5">Category</th>
                  <th class="px-5 py-3.5">Status</th>
                  <th class="px-5 py-3.5">Payment</th>
                  <th class="px-5 py-3.5">Assigned Agent</th>
                  <th class="px-5 py-3.5">Created</th>
                  <th class="px-5 py-3.5 text-right">Details</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 bg-white">
                <tr
                  v-for="ticket in data.recent_tickets"
                  :key="ticket.id"
                  class="cursor-pointer transition hover:bg-slate-50/80"
                  @click="router.push(`/requester/tickets/${ticket.id}`)"
                >
                  <td class="px-5 py-3.5 font-mono text-xs font-semibold text-blue-600">
                    {{ ticket.ticket_number }}
                  </td>
                  <td class="px-5 py-3.5 font-medium text-slate-900">{{ ticket.title }}</td>
                  <td class="px-5 py-3.5 text-xs text-slate-600">{{ ticket.category?.name }}</td>
                  <td class="px-5 py-3.5">
                    <StatusBadge :status="ticket.status" />
                  </td>
                  <td class="px-5 py-3.5">
                    <PaymentStatusBadge :status="ticket.payment_status" />
                  </td>
                  <td class="px-5 py-3.5 text-xs text-slate-700">
                    {{ ticket.agent?.name || 'Awaiting Assignment' }}
                  </td>
                  <td class="px-5 py-3.5 font-mono text-xs text-slate-500">
                    {{ formatDate(ticket.created_at) }}
                  </td>
                  <td class="px-5 py-3.5 text-right">
                    <RouterLink
                      :to="`/requester/tickets/${ticket.id}`"
                      class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                      @click.stop
                    >
                      View →
                    </RouterLink>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
    </div>
  </AppShell>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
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
      <!-- Welcome Banner -->
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#2563EB]">
              Requester Portal · {{ auth.userType }}
            </p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">Welcome, {{ auth.user?.name }}</h2>
            <p class="mt-1 text-sm text-slate-600">
              Submit technical issues, respond to quotations, and track support progress in real
              time.
            </p>
          </div>

          <div class="flex flex-wrap gap-2">
            <RouterLink
              to="/requester/tickets/create"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
            >
              + New Ticket
            </RouterLink>
            <RouterLink
              to="/requester/tickets"
              class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
            >
              View All Tickets
            </RouterLink>
          </div>
        </div>

        <div
          v-if="auth.user?.customer_organization"
          class="mt-4 rounded-lg border border-[#E2E8F0] bg-slate-50 px-4 py-3 text-xs text-slate-700"
        >
          <span class="font-semibold text-slate-900">
            {{ auth.user.customer_organization.organization_name }}
          </span>
          <span v-if="auth.user.customer_organization.address" class="text-slate-500">
            · {{ auth.user.customer_organization.address }}
          </span>
        </div>
      </div>

      <div
        v-if="dashboardStore.loading && !data"
        class="rounded-xl border border-[#E2E8F0] bg-white p-10 text-center text-sm text-slate-500"
      >
        Loading your dashboard...
      </div>

      <template v-else-if="data">
        <!-- 4 KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              My Total Tickets
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
              {{ kpis.my_total_tickets ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">All submitted requests</p>
          </div>

          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              Open / In Progress
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#2563EB]">
              {{ kpis.open_or_in_progress ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Currently active tickets</p>
          </div>

          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              Pending Approval / Payment
            </p>
            <p
              class="mt-2 font-mono text-2xl font-bold"
              :class="(kpis.pending_action_count || 0) > 0 ? 'text-amber-600' : 'text-slate-900'"
            >
              {{ kpis.pending_action_count ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Awaiting your action</p>
          </div>

          <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
              Resolved / Closed
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-emerald-800">
              {{ kpis.resolved_or_closed ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-emerald-700">Completed support issues</p>
          </div>
        </div>

        <!-- Conditional Action Required Alert Banner -->
        <div
          v-if="data.action_required_tickets?.length"
          class="rounded-xl border border-amber-300 bg-amber-50 p-6"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <p class="font-mono text-xs font-bold uppercase tracking-wider text-amber-800">
                Action Required ({{ data.action_required_tickets.length }})
              </p>
              <h3 class="mt-0.5 text-base font-bold text-amber-950">
                Quotations or payments are waiting for your confirmation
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
                  <span class="font-mono text-xs font-bold text-[#2563EB]">
                    {{ ticket.ticket_number }}
                  </span>
                  <span class="text-xs font-semibold text-amber-700">
                    {{ actionReason(ticket) }}
                  </span>
                </div>
                <p class="mt-0.5 text-sm font-medium text-slate-900">{{ ticket.title }}</p>
              </div>

              <RouterLink
                :to="`/requester/tickets/${ticket.id}`"
                class="rounded-lg bg-[#2563EB] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
              >
                Review Now
              </RouterLink>
            </li>
          </ul>
        </div>

        <!-- Recent Tickets Table -->
        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
          <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">Recent Tickets</h3>
              <p class="mt-0.5 text-xs text-slate-500">Your 5 most recently submitted requests.</p>
            </div>
            <RouterLink
              to="/requester/tickets/create"
              class="rounded-lg bg-[#2563EB] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
            >
              + New Ticket
            </RouterLink>
          </div>

          <div
            v-if="!data.recent_tickets?.length"
            class="p-8 text-center text-xs text-slate-500"
          >
            You haven't submitted any tickets yet.
          </div>

          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
              <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-3">Ticket #</th>
                  <th class="px-5 py-3">Title</th>
                  <th class="px-5 py-3">Category</th>
                  <th class="px-5 py-3">Status</th>
                  <th class="px-5 py-3">Payment</th>
                  <th class="px-5 py-3">Assigned Agent</th>
                  <th class="px-5 py-3">Created</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#E2E8F0] bg-white">
                <tr
                  v-for="ticket in data.recent_tickets"
                  :key="ticket.id"
                  class="cursor-pointer hover:bg-slate-50/80"
                  @click="router.push(`/requester/tickets/${ticket.id}`)"
                >
                  <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#2563EB]">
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
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
    </div>
  </AppShell>
</template>

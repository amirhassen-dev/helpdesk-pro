<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import PaymentStatusBadge from '@/components/PaymentStatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboards'

const router = useRouter()
const auth = useAuthStore()
const dashboardStore = useDashboardStore()

const data = computed(() => dashboardStore.agentData)
const kpis = computed(() => data.value?.kpis || {})

onMounted(() => {
  dashboardStore.fetchAgentDashboard()
})
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <!-- Agent Profile Summary Header -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-blue-600">
              Agent Workspace · {{ auth.user?.agent_profile?.specialization_title || 'Support Agent' }}
            </p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
              Welcome, {{ auth.user?.name }}
            </h2>
            <p class="mt-1 text-sm text-slate-600">
              Skill Level:
              <span class="font-mono font-medium uppercase text-slate-800">{{
                auth.user?.agent_profile?.skill_level || 'N/A'
              }}</span>
              · Max Active Capacity:
              <span class="font-mono font-medium text-slate-800">{{
                auth.user?.agent_profile?.max_active_tickets ?? 'N/A'
              }}</span>
            </p>
          </div>

          <RouterLink
            to="/agent/tickets"
            class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
          >
            All Assigned Tickets →
          </RouterLink>
        </div>

        <div v-if="auth.user?.categories?.length" class="mt-4 flex flex-wrap gap-2">
          <span
            v-for="cat in auth.user.categories"
            :key="cat.id"
            class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 ring-1 ring-blue-200"
          >
            {{ cat.name }}
          </span>
        </div>
      </div>

      <LoadingSkeleton v-if="dashboardStore.loading && !data" variant="kpis" :rows="4" />

      <template v-else-if="data">
        <!-- 4 KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Assigned to Me
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
              {{ kpis.assigned_to_me ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Active assigned workload</p>
          </div>

          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                In Progress
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-blue-600">
              {{ kpis.in_progress ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Currently diagnosing or working</p>
          </div>

          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Waiting for Visit
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                  <circle cx="12" cy="10" r="3" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-purple-700">
              {{ kpis.waiting_for_visit ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Scheduled field service tickets</p>
          </div>

          <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                Resolved This Month
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                  <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
              </div>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-emerald-800">
              {{ kpis.resolved_this_month ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-emerald-700">Completed solutions</p>
          </div>
        </div>

        <!-- Today's Physical Appointments Timeline Card -->
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-base font-semibold text-slate-900">Today's Appointments</h3>
              <p class="mt-0.5 text-xs text-slate-500">
                Active onsite support visits scheduled for today.
              </p>
            </div>
            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-blue-700 ring-1 ring-blue-200">
              {{ data.todays_appointments?.length || 0 }} today
            </span>
          </div>

          <EmptyState
            v-if="!data.todays_appointments?.length"
            title="No onsite visits scheduled today"
            description="Physical support appointments scheduled for today will appear on your timeline here."
          />

          <ul v-else class="mt-5 space-y-3 border-l-2 border-blue-200 pl-4">
            <li
              v-for="appt in data.todays_appointments"
              :key="appt.id"
              class="relative flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/40 p-4 transition hover:bg-slate-50"
            >
              <span
                class="absolute -left-[22px] top-6 h-2.5 w-2.5 rounded-full border-2 border-white bg-blue-600"
              />
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <span
                    class="rounded-full bg-slate-900 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-white"
                  >
                    {{ String(appt.start_time).slice(0, 5) }}
                    <template v-if="appt.end_time">– {{ String(appt.end_time).slice(0, 5) }}</template>
                  </span>
                  <RouterLink
                    v-if="appt.ticket?.id"
                    :to="`/agent/tickets/${appt.ticket.id}`"
                    class="font-mono text-xs font-bold text-blue-600 hover:underline"
                  >
                    {{ appt.ticket?.ticket_number }}
                  </RouterLink>
                  <AppointmentStatusBadge :status="appt.status" />
                </div>
                <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ appt.ticket?.title }}</p>
                <p class="mt-0.5 text-xs text-slate-600">
                  {{ appt.ticket?.requester?.name }}
                  <template v-if="appt.ticket?.contact_phone">
                    ·
                    <a
                      :href="`tel:${appt.ticket.contact_phone}`"
                      class="font-mono font-semibold text-blue-600 hover:underline"
                    >
                      {{ appt.ticket.contact_phone }}
                    </a>
                  </template>
                  <template v-if="appt.service_location">
                    · {{ appt.service_location.city }}, {{ appt.service_location.sub_city }} —
                    {{ appt.service_location.address }}
                  </template>
                </p>
              </div>

              <RouterLink
                v-if="appt.ticket?.id"
                :to="`/agent/tickets/${appt.ticket.id}`"
                class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
              >
                Open Workspace →
              </RouterLink>
            </li>
          </ul>
        </div>

        <!-- Priority Queue Table -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
              <h3 class="text-base font-semibold text-slate-900">Priority Queue</h3>
              <p class="mt-0.5 text-xs text-slate-500">
                Top active tickets ordered by urgency (Critical first) with Payment Gate status.
              </p>
            </div>
            <RouterLink
              to="/agent/tickets"
              class="text-xs font-semibold text-blue-600 hover:underline"
            >
              View Full Queue →
            </RouterLink>
          </div>

          <EmptyState
            v-if="!data.priority_queue?.length"
            title="Your priority queue is clear"
            description="No active tickets are waiting on your action right now."
          />

          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
              <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-3.5">Ticket #</th>
                  <th class="px-5 py-3.5">Title</th>
                  <th class="px-5 py-3.5">Requester</th>
                  <th class="px-5 py-3.5">Priority</th>
                  <th class="px-5 py-3.5">Status</th>
                  <th class="px-5 py-3.5">Payment Gate</th>
                  <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 bg-white">
                <tr
                  v-for="ticket in data.priority_queue"
                  :key="ticket.id"
                  class="cursor-pointer transition hover:bg-slate-50/80"
                  @click="router.push(`/agent/tickets/${ticket.id}`)"
                >
                  <td class="px-5 py-3.5 font-mono text-xs font-semibold text-blue-600">
                    {{ ticket.ticket_number }}
                  </td>
                  <td class="px-5 py-3.5 font-medium text-slate-900">{{ ticket.title }}</td>
                  <td class="px-5 py-3.5 text-xs text-slate-600">
                    {{ ticket.requester?.name }}
                  </td>
                  <td class="px-5 py-3.5">
                    <PriorityBadge :priority="ticket.priority" />
                  </td>
                  <td class="px-5 py-3.5">
                    <StatusBadge :status="ticket.status" />
                  </td>
                  <td class="px-5 py-3.5">
                    <PaymentStatusBadge :status="ticket.payment_status" />
                  </td>
                  <td class="px-5 py-3.5 text-right">
                    <RouterLink
                      :to="`/agent/tickets/${ticket.id}`"
                      class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
                      @click.stop
                    >
                      Open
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

<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue'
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
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#2563EB]">
              Agent Workspace · {{ auth.user?.agent_profile?.specialization_title || 'Support Agent' }}
            </p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">Welcome, {{ auth.user?.name }}</h2>
            <p class="mt-1 text-sm text-slate-600">
              Skill Level:
              <span class="font-mono uppercase">{{
                auth.user?.agent_profile?.skill_level || 'N/A'
              }}</span>
              · Max Active Tickets:
              <span class="font-mono">{{
                auth.user?.agent_profile?.max_active_tickets ?? 'N/A'
              }}</span>
            </p>
          </div>

          <RouterLink
            to="/agent/tickets"
            class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
          >
            All Assigned Tickets
          </RouterLink>
        </div>

        <div v-if="auth.user?.categories?.length" class="mt-4 flex flex-wrap gap-2">
          <span
            v-for="cat in auth.user.categories"
            :key="cat.id"
            class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-[#2563EB] ring-1 ring-blue-200"
          >
            {{ cat.name }}
          </span>
        </div>
      </div>

      <div
        v-if="dashboardStore.loading && !data"
        class="rounded-xl border border-[#E2E8F0] bg-white p-10 text-center text-sm text-slate-500"
      >
        Loading agent workspace metrics...
      </div>

      <template v-else-if="data">
        <!-- 4 KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              Assigned to Me
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
              {{ kpis.assigned_to_me ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Active assigned workload</p>
          </div>

          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              In Progress
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#2563EB]">
              {{ kpis.in_progress ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Currently diagnosing or working</p>
          </div>

          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
              Waiting for Physical Visit
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-amber-600">
              {{ kpis.waiting_for_visit ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Scheduled field service tickets</p>
          </div>

          <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
              Resolved This Month
            </p>
            <p class="mt-2 font-mono text-2xl font-bold text-emerald-800">
              {{ kpis.resolved_this_month ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-emerald-700">Completed solutions</p>
          </div>
        </div>

        <!-- Today's Physical Appointments Card -->
        <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-base font-bold text-slate-900">Today's Appointments</h3>
              <p class="mt-0.5 text-xs text-slate-500">
                Active onsite support visits scheduled for today.
              </p>
            </div>
            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-[#2563EB]">
              {{ data.todays_appointments?.length || 0 }} today
            </span>
          </div>

          <div
            v-if="!data.todays_appointments?.length"
            class="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-6 text-center text-xs text-slate-500"
          >
            No onsite visits scheduled for today.
          </div>

          <ul v-else class="mt-4 space-y-3">
            <li
              v-for="appt in data.todays_appointments"
              :key="appt.id"
              class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E2E8F0] p-4 hover:bg-slate-50"
            >
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-mono text-xs font-bold text-[#2563EB]">
                    {{ appt.ticket?.ticket_number }}
                  </span>
                  <AppointmentStatusBadge :status="appt.status" />
                  <span class="font-mono text-xs text-slate-600">
                    {{ String(appt.start_time).slice(0, 5) }}
                    <template v-if="appt.end_time">– {{ String(appt.end_time).slice(0, 5) }}</template>
                  </span>
                </div>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ appt.ticket?.title }}</p>
                <p class="mt-0.5 text-xs text-slate-600">
                  {{ appt.ticket?.requester?.name }}
                  <template v-if="appt.ticket?.contact_phone">
                    ·
                    <a
                      :href="`tel:${appt.ticket.contact_phone}`"
                      class="font-mono font-medium text-[#2563EB] hover:underline"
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
                class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
              >
                Open Workspace
              </RouterLink>
            </li>
          </ul>
        </div>

        <!-- Priority Queue Table -->
        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
          <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">Priority Queue</h3>
              <p class="mt-0.5 text-xs text-slate-500">
                Top active tickets ordered by urgency (Critical first) and Payment Gate status.
              </p>
            </div>
            <RouterLink
              to="/agent/tickets"
              class="text-xs font-semibold text-[#2563EB] hover:underline"
            >
              View Full Queue →
            </RouterLink>
          </div>

          <div
            v-if="!data.priority_queue?.length"
            class="p-8 text-center text-xs text-slate-500"
          >
            Your active priority queue is clear.
          </div>

          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
              <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-3">Ticket #</th>
                  <th class="px-5 py-3">Title</th>
                  <th class="px-5 py-3">Requester</th>
                  <th class="px-5 py-3">Priority</th>
                  <th class="px-5 py-3">Status</th>
                  <th class="px-5 py-3">Payment Gate</th>
                  <th class="px-5 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#E2E8F0] bg-white">
                <tr
                  v-for="ticket in data.priority_queue"
                  :key="ticket.id"
                  class="cursor-pointer hover:bg-slate-50/80"
                  @click="router.push(`/agent/tickets/${ticket.id}`)"
                >
                  <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#2563EB]">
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
                      class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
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

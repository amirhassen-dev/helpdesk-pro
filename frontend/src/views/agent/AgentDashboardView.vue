<script setup>
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useTicketStore } from '@/stores/tickets'

const auth = useAuthStore()
const ticketStore = useTicketStore()

onMounted(() => {
  ticketStore.fetchTodayAppointments()
})
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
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

        <div v-if="auth.user?.categories?.length" class="mt-4 flex flex-wrap gap-2">
          <span
            v-for="cat in auth.user.categories"
            :key="cat.id"
            class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-[#2563EB] ring-1 ring-blue-200"
          >
            {{ cat.name }}
          </span>
        </div>

        <div class="mt-5">
          <RouterLink
            to="/agent/tickets"
            class="inline-flex rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
          >
            View Assigned Tickets
          </RouterLink>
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
            {{ ticketStore.todayAppointments.length }} today
          </span>
        </div>

        <div
          v-if="!ticketStore.todayAppointments.length"
          class="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-6 text-center text-xs text-slate-500"
        >
          No onsite visits scheduled for today.
        </div>

        <ul v-else class="mt-4 space-y-3">
          <li
            v-for="appt in ticketStore.todayAppointments"
            :key="appt.id"
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E2E8F0] p-4 hover:bg-slate-50"
          >
            <div>
              <div class="flex items-center gap-2">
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
                {{ appt.ticket?.requester?.name }} ·
                {{ appt.service_location?.city }}, {{ appt.service_location?.sub_city }} —
                {{ appt.service_location?.address }}
              </p>
            </div>

            <RouterLink
              :to="`/agent/tickets/${appt.ticket_id}`"
              class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#2563EB] hover:text-[#2563EB]"
            >
              Open Workspace
            </RouterLink>
          </li>
        </ul>
      </div>
    </div>
  </AppShell>
</template>

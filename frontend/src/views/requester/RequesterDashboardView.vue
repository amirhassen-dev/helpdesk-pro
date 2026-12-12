<script setup>
import { RouterLink } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
        <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#2563EB]">
          Requester Portal · {{ auth.userType }}
        </p>
        <h2 class="mt-1 text-xl font-bold text-slate-900">Welcome, {{ auth.user?.name }}</h2>
        <p class="mt-1 text-sm text-slate-600">
          Submit technical issues and track progress in real time.
        </p>

        <div
          v-if="auth.user?.customer_organization"
          class="mt-4 rounded-lg border border-[#E2E8F0] bg-slate-50 p-4 text-sm"
        >
          <p class="font-semibold text-slate-900">
            Organization: {{ auth.user.customer_organization.organization_name }}
          </p>
          <p class="mt-1 text-xs text-slate-600">
            {{ auth.user.customer_organization.address || 'No address provided' }}
          </p>
        </div>

        <div class="mt-5 flex flex-wrap gap-3">
          <RouterLink
            to="/requester/tickets/create"
            class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
          >
            + Create New Ticket
          </RouterLink>
          <RouterLink
            to="/requester/tickets"
            class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            View My Tickets
          </RouterLink>
          <RouterLink
            to="/requester/locations"
            class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Service Locations
          </RouterLink>
        </div>
      </div>
    </div>
  </AppShell>
</template>

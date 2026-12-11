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
          Admin Control Center · {{ auth.userType }}
        </p>
        <h2 class="mt-1 text-xl font-bold text-slate-900">Welcome, {{ auth.user?.name }}</h2>
        <p class="mt-1 text-sm text-slate-600">
          Onboard skill-based Agents and route incoming tickets via Smart Category Matching.
        </p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <RouterLink
          to="/admin/agents"
          class="rounded-xl border border-[#E2E8F0] bg-white p-5 transition hover:border-[#2563EB]"
        >
          <p class="font-mono text-xs font-semibold uppercase text-[#2563EB]">Agents &amp; Skills</p>
          <h3 class="mt-1 text-base font-bold text-slate-900">Agent Management</h3>
          <p class="mt-1 text-xs text-slate-600">
            Create agents, assign specializations and categories, and monitor active workloads.
          </p>
        </RouterLink>

        <RouterLink
          to="/admin/tickets"
          class="rounded-xl border border-[#E2E8F0] bg-white p-5 transition hover:border-[#2563EB]"
        >
          <p class="font-mono text-xs font-semibold uppercase text-[#2563EB]">Dispatch Queue</p>
          <h3 class="mt-1 text-base font-bold text-slate-900">All Tickets &amp; Smart Assign</h3>
          <p class="mt-1 text-xs text-slate-600">
            Filter all internal and external tickets and assign matching specialists.
          </p>
        </RouterLink>
      </div>
    </div>
  </AppShell>
</template>

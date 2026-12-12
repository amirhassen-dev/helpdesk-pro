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
          Onboard skill-based Agents, dispatch tickets, approve quotations, and verify customer
          payments.
        </p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <RouterLink
          to="/admin/agents"
          class="rounded-xl border border-[#E2E8F0] bg-white p-5 transition hover:border-[#2563EB]"
        >
          <p class="font-mono text-xs font-semibold uppercase text-[#2563EB]">Agents &amp; Skills</p>
          <h3 class="mt-1 text-base font-bold text-slate-900">Agent Management</h3>
          <p class="mt-1 text-xs text-slate-600">
            Specializations, categories, and workloads.
          </p>
        </RouterLink>

        <RouterLink
          to="/admin/tickets"
          class="rounded-xl border border-[#E2E8F0] bg-white p-5 transition hover:border-[#2563EB]"
        >
          <p class="font-mono text-xs font-semibold uppercase text-[#2563EB]">Dispatch Queue</p>
          <h3 class="mt-1 text-base font-bold text-slate-900">All Tickets</h3>
          <p class="mt-1 text-xs text-slate-600">
            Smart-assign incoming tickets to specialists.
          </p>
        </RouterLink>

        <RouterLink
          to="/admin/quotations"
          class="rounded-xl border border-[#E2E8F0] bg-white p-5 transition hover:border-[#2563EB]"
        >
          <p class="font-mono text-xs font-semibold uppercase text-[#2563EB]">Approvals</p>
          <h3 class="mt-1 text-base font-bold text-slate-900">Quotation Queue</h3>
          <p class="mt-1 text-xs text-slate-600">
            Review agent estimates before customer release.
          </p>
        </RouterLink>

        <RouterLink
          to="/admin/payments"
          class="rounded-xl border border-[#E2E8F0] bg-white p-5 transition hover:border-[#2563EB]"
        >
          <p class="font-mono text-xs font-semibold uppercase text-[#2563EB]">Finance Gate</p>
          <h3 class="mt-1 text-base font-bold text-slate-900">Payment Verification</h3>
          <p class="mt-1 text-xs text-slate-600">
            Verify proofs and unlock external ticket work.
          </p>
        </RouterLink>
      </div>
    </div>
  </AppShell>
</template>

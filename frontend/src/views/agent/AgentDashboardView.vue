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
    </div>
  </AppShell>
</template>

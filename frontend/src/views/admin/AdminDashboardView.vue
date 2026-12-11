<script setup>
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
          Role-scoped Sanctum session active. Ready for Phase 4 Agent &amp; Skill-Based Ticket
          Management.
        </p>
      </div>
    </div>
  </AppShell>
</template>

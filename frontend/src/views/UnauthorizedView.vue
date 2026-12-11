<script setup>
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-[#F8FAFC] p-6">
    <div class="max-w-md rounded-xl border border-[#E2E8F0] bg-white p-6 text-center shadow-xs">
      <p class="font-mono text-xs font-bold uppercase tracking-wider text-red-600">403 Forbidden</p>
      <h1 class="mt-2 text-xl font-bold text-slate-900">Access Restricted</h1>
      <p class="mt-2 text-sm text-slate-600">
        Your role (<span class="font-mono">{{ auth.role || 'guest' }}</span
        >) does not have permission to view this page.
      </p>
      <RouterLink
        :to="auth.homeRoute"
        class="mt-5 inline-flex rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
      >
        Return to My Dashboard
      </RouterLink>
    </div>
  </div>
</template>

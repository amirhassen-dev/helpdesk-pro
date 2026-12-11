<script setup>
import { onMounted, ref } from 'vue'
import api from '@/services/api'

const health = ref(null)
const error = ref(null)
const checking = ref(false)

async function checkApiHealth() {
  checking.value = true
  error.value = null
  try {
    const { data } = await api.get('/health')
    health.value = data
  } catch (err) {
    health.value = null
    error.value =
      err.response?.data?.message ||
      'Backend API not reachable at http://127.0.0.1:8000/api/v1 (start Laravel with php artisan serve)'
  } finally {
    checking.value = false
  }
}

onMounted(() => {
  checkApiHealth()
})
</script>

<template>
  <div class="min-h-screen bg-[#F8FAFC] p-6 md:p-10">
    <div class="mx-auto max-w-4xl space-y-6">
      <header class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <p class="font-mono text-xs font-medium uppercase tracking-wider text-[#2563EB]">
              Phase 1 · Environment Initialized
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
              Unified IT Helpdesk, Customer Support &amp; Payment System
            </h1>
          </div>
          <span
            class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 font-mono text-xs font-semibold text-[#2563EB] ring-1 ring-blue-200"
          >
            Vue 3 + Tailwind CSS + Pinia + Router
          </span>
        </div>
      </header>

      <section class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
          <h2 class="text-sm font-semibold text-slate-900">Frontend Stack Ready</h2>
          <ul class="mt-3 space-y-1.5 text-sm text-slate-600">
            <li>• Vue 3 + Vite dev server (<span class="font-mono text-xs">:5173</span>)</li>
            <li>• Tailwind CSS v4 configured with Royal Blue (<span class="font-mono text-xs">#2563EB</span>)</li>
            <li>• Vue Router, Pinia store &amp; Axios client (<span class="font-mono text-xs">/api/v1</span>)</li>
          </ul>
        </div>

        <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Backend &amp; MySQL Health</h2>
            <button
              type="button"
              :disabled="checking"
              class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-blue-700 disabled:opacity-50"
              @click="checkApiHealth"
            >
              {{ checking ? 'Checking...' : 'Check API' }}
            </button>
          </div>

          <div v-if="health" class="mt-3 rounded-lg bg-emerald-50 p-3 text-xs text-emerald-800">
            <p class="font-semibold">Connected: {{ health.app }} ({{ health.status }})</p>
            <p class="mt-1 font-mono">
              Database: {{ health.database }} · Driver: {{ health.connection }}
            </p>
          </div>

          <div v-else-if="error" class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
            {{ error }}
          </div>

          <p v-else class="mt-3 text-xs text-slate-500">Checking API connection...</p>
        </div>
      </section>
    </div>
  </div>
</template>

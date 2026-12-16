<script setup>
import ToastContainer from '@/components/ToastContainer.vue'
import { useIdleTimeout } from '@/composables/useIdleTimeout'

const { showWarning, remainingSeconds, stayLoggedIn, signOutNow } = useIdleTimeout()
</script>

<template>
  <RouterView />
  <ToastContainer />

  <!-- 30-Second Inactivity Warning Modal -->
  <div
    v-if="showWarning"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="idle-warning-title"
  >
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]" />
    <div
      class="relative z-10 w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl"
    >
      <div class="flex items-start gap-3.5">
        <div
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            class="h-5 w-5"
            aria-hidden="true"
          >
            <circle cx="12" cy="12" r="10" />
            <polyline points="12 6 12 12 16 14" />
          </svg>
        </div>

        <div class="min-w-0 flex-1">
          <h3 id="idle-warning-title" class="text-base font-semibold text-slate-900">
            Session Expiring Soon
          </h3>
          <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
            Are you still there? You will be signed out in
            <span class="font-mono font-bold text-amber-700">{{ remainingSeconds }} seconds</span>
            due to inactivity.
          </p>
        </div>
      </div>

      <div class="mt-6 flex justify-end gap-2.5">
        <button
          type="button"
          class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
          @click="signOutNow"
        >
          Sign Out Now
        </button>
        <button
          type="button"
          class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
          @click="stayLoggedIn"
        >
          Stay Logged In
        </button>
      </div>
    </div>
  </div>
</template>

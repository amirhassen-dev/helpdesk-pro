<script setup>
import { computed } from 'vue'

const props = defineProps({
  cardWidth: {
    type: String,
    default: 'md',
    validator: (value) => ['md', 'lg'].includes(value),
  },
})

const cardMaxWidthClass = computed(() =>
  props.cardWidth === 'lg' ? 'max-w-lg' : 'max-w-md'
)

const features = [
  {
    id: 'matching',
    title: 'Skill-Based Agent Matching',
    desc: 'Routes tickets to specialized technicians by category and live workload.',
  },
  {
    id: 'tracking',
    title: 'Remote & Onsite Tracking',
    desc: 'Full lifecycle logs from phone diagnosis through scheduled physical visits.',
  },
  {
    id: 'billing',
    title: 'Verified Upfront Billing',
    desc: 'Admin-approved quotations and receipt verification before service execution.',
  },
]
</script>

<template>
  <div class="grid min-h-screen bg-slate-50 lg:h-screen lg:grid-cols-12 lg:overflow-hidden">
    <!-- Left Brand Panel (Desktop) -->
    <aside
      class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-blue-600 via-blue-700 to-slate-900 p-10 text-white lg:col-span-5 lg:flex"
    >
      <!-- Subtle Decorative Background Glow -->
      <div
        class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-white/10 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-blue-400/20 blur-3xl"
        aria-hidden="true"
      />

      <!-- Top Brand Mark -->
      <div class="relative z-10 flex items-center gap-3">
        <div
          class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 backdrop-blur-sm"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="h-5 w-5 text-white"
            aria-hidden="true"
          >
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
          </svg>
        </div>
        <div>
          <span class="block text-lg font-bold tracking-tight text-white">HelpDesk Pro</span>
          <span class="block text-[11px] font-medium text-blue-100/90">
            Unified IT Support Portal
          </span>
        </div>
      </div>

      <!-- Center Headline & Highlights -->
      <div class="relative z-10 space-y-6">
        <div class="space-y-2.5">
          <h2 class="text-3xl leading-tight font-semibold tracking-tight text-white">
            Smarter IT Support &amp; Service Billing in One Place
          </h2>
          <p class="text-sm leading-relaxed text-blue-100/90">
            Resolve internal and customer requests faster with clear accountability and upfront
            payment verification.
          </p>
        </div>

        <ul class="space-y-3.5">
          <li
            v-for="item in features"
            :key="item.id"
            class="flex items-start gap-3 rounded-xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-sm"
          >
            <div
              class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-blue-50"
            >
              <!-- Agent Matching -->
              <svg
                v-if="item.id === 'matching'"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.9"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="h-4 w-4"
                aria-hidden="true"
              >
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="m17 11 2 2 4-4" />
              </svg>
              <!-- Remote & Onsite Tracking -->
              <svg
                v-else-if="item.id === 'tracking'"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.9"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="h-4 w-4"
                aria-hidden="true"
              >
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                <circle cx="12" cy="10" r="3" />
              </svg>
              <!-- Verified Upfront Billing -->
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.9"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="h-4 w-4"
                aria-hidden="true"
              >
                <rect width="20" height="14" x="2" y="5" rx="2" />
                <path d="M2 10h20" />
                <path d="m9 15 2 2 4-4" />
              </svg>
            </div>
            <div>
              <p class="text-sm font-semibold text-white">{{ item.title }}</p>
              <p class="mt-0.5 text-xs leading-snug text-blue-100/85">{{ item.desc }}</p>
            </div>
          </li>
        </ul>
      </div>

      <!-- Bottom Version Footer -->
      <div class="relative z-10 flex items-center justify-between text-xs text-blue-200/80">
        <span>HelpDesk Pro v1.0</span>
        <span>Enterprise Support &amp; Billing</span>
      </div>
    </aside>

    <!-- Right Form Panel -->
    <main
      class="col-span-12 flex items-center justify-center p-4 sm:p-6 lg:col-span-7 lg:p-8"
    >
      <div
        class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7"
        :class="cardMaxWidthClass"
      >
        <!-- Compact Mobile Brand Header -->
        <div class="mb-4 flex items-center gap-2 lg:hidden">
          <div
            class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 text-white shadow-sm"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="h-4 w-4"
              aria-hidden="true"
            >
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
            </svg>
          </div>
          <span class="text-base font-bold tracking-tight text-slate-900">HelpDesk Pro</span>
        </div>

        <slot />
      </div>
    </main>
  </div>
</template>

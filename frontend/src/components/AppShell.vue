<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notificationStore'

const auth = useAuthStore()
const notificationStore = useNotificationStore()
const router = useRouter()
const route = useRoute()
const mobileMenuOpen = ref(false)

const userInitials = computed(() => {
  const name = (auth.user?.name || 'User').trim()
  const parts = name.split(/\s+/).filter(Boolean)
  if (parts.length >= 2) {
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
})

const roleBadgeLabel = computed(() => {
  if (auth.role === 'admin') return 'Admin'
  if (auth.role === 'agent') return 'Agent'
  if (auth.role === 'requester') return 'Requester'
  return 'User'
})

const navGroups = computed(() => {
  if (auth.role === 'admin') {
    return [
      {
        title: 'Operations',
        items: [
          { label: 'Dashboard', to: '/admin/dashboard', icon: 'home' },
          { label: 'All Tickets', to: '/admin/tickets', icon: 'ticket' },
        ],
      },
      {
        title: 'Finance',
        items: [
          { label: 'Quotation Approvals', to: '/admin/quotations', icon: 'document' },
          { label: 'Payment Verification', to: '/admin/payments', icon: 'card' },
        ],
      },
      {
        title: 'Management',
        items: [
          { label: 'Agent Management', to: '/admin/agents', icon: 'badge' },
          { label: 'Users', to: '/admin/users', icon: 'users' },
          { label: 'Categories', to: '/admin/categories', icon: 'tag' },
          { label: 'Departments', to: '/admin/departments', icon: 'building' },
          { label: 'Organizations', to: '/admin/organizations', icon: 'briefcase' },
        ],
      },
      {
        title: 'Analytics',
        items: [{ label: 'Reports & Export', to: '/admin/reports', icon: 'chart' }],
      },
    ]
  }
  if (auth.role === 'agent') {
    return [
      {
        title: 'Workspace',
        items: [
          { label: 'Dashboard', to: '/agent/dashboard', icon: 'home' },
          { label: 'Assigned Tickets', to: '/agent/tickets', icon: 'ticket' },
        ],
      },
    ]
  }
  if (auth.role === 'requester') {
    return [
      {
        title: 'Support Portal',
        items: [
          { label: 'Dashboard', to: '/requester/dashboard', icon: 'home' },
          { label: 'Create Ticket', to: '/requester/tickets/create', icon: 'plus' },
          { label: 'My Tickets', to: '/requester/tickets', icon: 'ticket' },
          { label: 'Service Locations', to: '/requester/locations', icon: 'map' },
        ],
      },
    ]
  }
  return []
})

function isNavActive(to) {
  if (route.path === to) return true
  if (to === '/agent/tickets' && route.path.startsWith('/agent/tickets/')) return true
  if (
    to === '/requester/tickets' &&
    route.path.startsWith('/requester/tickets/') &&
    route.path !== '/requester/tickets/create'
  ) {
    return true
  }
  return false
}

async function handleLogout() {
  notificationStore.reset()
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-[#F8FAFC] text-[#0F172A]">
    <!-- Fixed Desktop Sidebar (240px) -->
    <aside
      class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-slate-200 bg-white lg:flex"
    >
      <!-- Brand Header -->
      <div class="flex h-16 items-center justify-between gap-2 border-b border-slate-200 px-4">
        <RouterLink :to="auth.homeRoute" class="flex items-center gap-2.5">
          <div
            class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#2563EB] text-white shadow-sm"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              class="h-4 w-4"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
              />
            </svg>
          </div>
          <div>
            <p class="text-sm font-bold leading-tight tracking-tight text-slate-900">HelpDesk Pro</p>
            <p class="font-mono text-[10px] font-medium text-slate-500">Enterprise v5.0</p>
          </div>
        </RouterLink>

        <span
          class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-blue-700 ring-1 ring-blue-200"
        >
          {{ roleBadgeLabel }}
        </span>
      </div>

      <!-- Icon-led Grouped Navigation -->
      <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        <div v-for="group in navGroups" :key="group.title" class="space-y-1">
          <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
            {{ group.title }}
          </p>
          <RouterLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            class="group flex items-center gap-2.5 rounded-lg border-l-2 px-3 py-2 text-sm transition"
            :class="
              isNavActive(item.to)
                ? 'border-blue-600 bg-blue-50 font-medium text-blue-700'
                : 'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900'
            "
          >
            <!-- Nav SVG Icons -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="h-4 w-4 shrink-0"
              :class="isNavActive(item.to) ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600'"
              aria-hidden="true"
            >
              <template v-if="item.icon === 'home'">
                <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
              </template>
              <template v-else-if="item.icon === 'ticket'">
                <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                <path d="M13 5v2" />
                <path d="M13 17v2" />
                <path d="M13 11v2" />
              </template>
              <template v-else-if="item.icon === 'document'">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                <path d="M14 2v6h6" />
                <path d="M16 13H8" />
                <path d="M16 17H8" />
              </template>
              <template v-else-if="item.icon === 'card'">
                <rect width="20" height="14" x="2" y="5" rx="2" />
                <path d="M2 10h20" />
              </template>
              <template v-else-if="item.icon === 'badge'">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="m16 11 2 2 4-4" />
              </template>
              <template v-else-if="item.icon === 'users'">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
              </template>
              <template v-else-if="item.icon === 'tag'">
                <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z" />
                <path d="M7 7h.01" />
              </template>
              <template v-else-if="item.icon === 'building'">
                <rect width="16" height="20" x="4" y="2" rx="2" />
                <path d="M9 22v-4h6v4" />
                <path d="M8 6h.01" />
                <path d="M16 6h.01" />
                <path d="M8 10h.01" />
                <path d="M16 10h.01" />
                <path d="M8 14h.01" />
                <path d="M16 14h.01" />
              </template>
              <template v-else-if="item.icon === 'briefcase'">
                <rect width="20" height="14" x="2" y="7" rx="2" />
                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
              </template>
              <template v-else-if="item.icon === 'chart'">
                <path d="M3 3v18h18" />
                <path d="m19 9-5 5-4-4-3 3" />
              </template>
              <template v-else-if="item.icon === 'plus'">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 8v8" />
                <path d="M8 12h8" />
              </template>
              <template v-else-if="item.icon === 'map'">
                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                <circle cx="12" cy="10" r="3" />
              </template>
            </svg>
            <span class="truncate">{{ item.label }}</span>
          </RouterLink>
        </div>
      </nav>

      <!-- Bottom User Profile & Logout -->
      <div class="border-t border-slate-200 p-3.5">
        <RouterLink
          :to="auth.homeRoute"
          class="mb-2.5 flex items-center gap-3 rounded-lg bg-slate-50 p-2.5 transition hover:bg-slate-100"
        >
          <div
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600/10 font-mono text-xs font-bold text-blue-700 ring-1 ring-blue-200"
          >
            {{ userInitials }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-semibold text-slate-900">{{ auth.user?.name }}</p>
            <p class="truncate text-[11px] capitalize text-slate-500">
              {{ auth.role }} · {{ auth.userType }}
            </p>
          </div>
        </RouterLink>
        <button
          type="button"
          :disabled="auth.loading"
          class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
          @click="handleLogout"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            class="h-3.5 w-3.5 text-slate-500"
            aria-hidden="true"
          >
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" x2="9" y1="12" y2="12" />
          </svg>
          Sign Out
        </button>
      </div>
    </aside>

    <!-- Mobile Drawer -->
    <div v-if="mobileMenuOpen" class="fixed inset-0 z-40 lg:hidden">
      <div class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]" @click="mobileMenuOpen = false" />
      <aside class="fixed inset-y-0 left-0 flex w-64 flex-col bg-white shadow-xl">
        <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
          <div class="flex items-center gap-2">
            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#2563EB] text-white">
              <span class="font-mono text-xs font-bold">HD</span>
            </div>
            <span class="text-sm font-bold text-slate-900">HelpDesk Pro</span>
          </div>
          <button
            type="button"
            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600"
            @click="mobileMenuOpen = false"
          >
            Close
          </button>
        </div>

        <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-4">
          <div v-for="group in navGroups" :key="group.title" class="space-y-1">
            <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
              {{ group.title }}
            </p>
            <RouterLink
              v-for="item in group.items"
              :key="item.to"
              :to="item.to"
              class="block rounded-lg border-l-2 px-3 py-2 text-sm transition"
              :class="
                isNavActive(item.to)
                  ? 'border-blue-600 bg-blue-50 font-medium text-blue-700'
                  : 'border-transparent text-slate-700 hover:bg-slate-50'
              "
              @click="mobileMenuOpen = false"
            >
              {{ item.label }}
            </RouterLink>
          </div>
        </nav>

        <div class="border-t border-slate-200 p-4">
          <div class="mb-2.5 flex items-center gap-2.5">
            <div
              class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600/10 font-mono text-xs font-bold text-blue-700"
            >
              {{ userInitials }}
            </div>
            <div class="min-w-0">
              <p class="truncate text-xs font-semibold text-slate-900">{{ auth.user?.name }}</p>
              <p class="text-[11px] capitalize text-slate-500">{{ auth.role }} · {{ auth.userType }}</p>
            </div>
          </div>
          <button
            type="button"
            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
            @click="handleLogout"
          >
            Sign Out
          </button>
        </div>
      </aside>
    </div>

    <!-- Main Column -->
    <div class="lg:pl-60">
      <AppHeader @open-mobile-menu="mobileMenuOpen = true" />

      <main class="mx-auto max-w-[1440px] p-4 sm:p-6">
        <slot />
      </main>
    </div>
  </div>
</template>

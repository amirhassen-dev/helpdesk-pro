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

const navGroups = computed(() => {
  if (auth.role === 'admin') {
    return [
      {
        title: 'Operations',
        items: [
          { label: 'Dashboard', to: '/admin/dashboard' },
          { label: 'All Tickets', to: '/admin/tickets' },
        ],
      },
      {
        title: 'Finance',
        items: [
          { label: 'Quotation Approvals', to: '/admin/quotations' },
          { label: 'Payment Verification', to: '/admin/payments' },
        ],
      },
      {
        title: 'Management',
        items: [
          { label: 'Agent Management', to: '/admin/agents' },
          { label: 'Users', to: '/admin/users' },
          { label: 'Categories', to: '/admin/categories' },
          { label: 'Departments', to: '/admin/departments' },
          { label: 'Organizations', to: '/admin/organizations' },
        ],
      },
      {
        title: 'Analytics',
        items: [{ label: 'Reports & Export', to: '/admin/reports' }],
      },
    ]
  }
  if (auth.role === 'agent') {
    return [
      {
        title: 'Workspace',
        items: [
          { label: 'Dashboard', to: '/agent/dashboard' },
          { label: 'Assigned Tickets', to: '/agent/tickets' },
        ],
      },
    ]
  }
  if (auth.role === 'requester') {
    return [
      {
        title: 'Support Portal',
        items: [
          { label: 'Dashboard', to: '/requester/dashboard' },
          { label: 'Create Ticket', to: '/requester/tickets/create' },
          { label: 'My Tickets', to: '/requester/tickets' },
          { label: 'Service Locations', to: '/requester/locations' },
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
  <div class="min-h-screen bg-[#F8FAFC] text-slate-900">
    <!-- Fixed Sidebar (Desktop 240px) -->
    <aside
      class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-[#E2E8F0] bg-white lg:flex"
    >
      <div class="flex h-16 items-center gap-2.5 border-b border-[#E2E8F0] px-5">
        <div
          class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#2563EB] font-mono text-sm font-bold text-white"
        >
          IT
        </div>
        <div>
          <p class="text-sm font-semibold leading-tight text-slate-900">Helpdesk Portal</p>
          <p class="font-mono text-[11px] text-slate-500">v5.0 · Enterprise</p>
        </div>
      </div>

      <nav class="flex-1 space-y-4 overflow-y-auto p-3">
        <div v-for="group in navGroups" :key="group.title" class="space-y-1">
          <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">
            {{ group.title }}
          </p>
          <RouterLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition"
            :class="
              isNavActive(item.to)
                ? 'bg-blue-50 text-[#2563EB]'
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
            "
          >
            {{ item.label }}
          </RouterLink>
        </div>
      </nav>

      <div class="border-t border-[#E2E8F0] p-4">
        <div class="mb-3 rounded-lg bg-slate-50 p-3">
          <p class="truncate text-xs font-semibold text-slate-900">{{ auth.user?.name }}</p>
          <p class="truncate text-xs text-slate-500">{{ auth.user?.email }}</p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <span
              class="rounded bg-blue-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-[#2563EB]"
            >
              {{ auth.role }}
            </span>
            <span
              class="rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-medium uppercase text-slate-700"
            >
              {{ auth.userType }}
            </span>
          </div>
        </div>
        <button
          type="button"
          :disabled="auth.loading"
          class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
          @click="handleLogout"
        >
          Logout
        </button>
      </div>
    </aside>

    <!-- Mobile drawer -->
    <div v-if="mobileMenuOpen" class="fixed inset-0 z-40 lg:hidden">
      <div class="fixed inset-0 bg-slate-900/40" @click="mobileMenuOpen = false" />
      <aside class="fixed inset-y-0 left-0 flex w-60 flex-col bg-white shadow-xl">
        <div class="flex h-16 items-center justify-between border-b border-[#E2E8F0] px-5">
          <span class="text-sm font-semibold text-slate-900">Helpdesk Portal</span>
          <button
            type="button"
            class="text-xs font-medium text-slate-500"
            @click="mobileMenuOpen = false"
          >
            Close
          </button>
        </div>
        <nav class="flex-1 space-y-4 overflow-y-auto p-3">
          <div v-for="group in navGroups" :key="group.title" class="space-y-1">
            <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">
              {{ group.title }}
            </p>
            <RouterLink
              v-for="item in group.items"
              :key="item.to"
              :to="item.to"
              class="block rounded-lg px-3 py-2 text-sm font-medium transition"
              :class="
                isNavActive(item.to)
                  ? 'bg-blue-50 text-[#2563EB]'
                  : 'text-slate-700 hover:bg-slate-100'
              "
              @click="mobileMenuOpen = false"
            >
              {{ item.label }}
            </RouterLink>
          </div>
        </nav>
        <div class="border-t border-[#E2E8F0] p-4">
          <button
            type="button"
            class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs font-medium text-slate-700"
            @click="handleLogout"
          >
            Logout
          </button>
        </div>
      </aside>
    </div>

    <!-- Main Column -->
    <div class="lg:pl-60">
      <AppHeader @open-mobile-menu="mobileMenuOpen = true" />

      <main class="p-4 sm:p-6">
        <slot />
      </main>
    </div>
  </div>
</template>

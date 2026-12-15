<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notificationStore'

defineProps({
  pageTitle: { type: String, default: '' },
})

const emit = defineEmits(['open-mobile-menu'])

const auth = useAuthStore()
const notificationStore = useNotificationStore()
const router = useRouter()
const route = useRoute()

const quickSearch = ref('')
const dropdownOpen = ref(false)
const dropdownRef = ref(null)

const primaryCta = computed(() => {
  if (auth.role === 'requester') {
    return { label: '+ New Ticket', to: '/requester/tickets/create' }
  }
  if (auth.role === 'admin') {
    return { label: '+ Add Agent', to: '/admin/agents?create=1' }
  }
  return null
})

function handleQuickSearch() {
  const q = quickSearch.value.trim()
  let target = '/requester/tickets'
  if (auth.role === 'admin') target = '/admin/tickets'
  else if (auth.role === 'agent') target = '/agent/tickets'

  router.push({ path: target, query: q ? { search: q } : {} })
}

function handleClickOutside(event) {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    dropdownOpen.value = false
  }
}

onMounted(() => {
  if (auth.isAuthenticated) {
    notificationStore.startPolling()
  }
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
  notificationStore.stopPolling()
})

function toggleDropdown() {
  dropdownOpen.value = !dropdownOpen.value
  if (dropdownOpen.value) {
    notificationStore.fetchNotifications()
  }
}

async function handleNotificationClick(item) {
  if (!item.is_read) {
    await notificationStore.markAsRead(item.id)
  }
  dropdownOpen.value = false

  if (item.ticket_id) {
    if (auth.role === 'requester') {
      router.push(`/requester/tickets/${item.ticket_id}`)
    } else if (auth.role === 'agent') {
      router.push(`/agent/tickets/${item.ticket_id}`)
    } else if (auth.role === 'admin') {
      router.push('/admin/tickets')
    }
  }
}

function formatTime(iso) {
  if (!iso) return ''
  return new Date(iso).toLocaleString()
}
</script>

<template>
  <header
    class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6"
  >
    <!-- Left: Hamburger + Breadcrumb / Page Title -->
    <div class="flex min-w-0 items-center gap-3">
      <button
        type="button"
        aria-label="Open navigation menu"
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden"
        @click="emit('open-mobile-menu')"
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
          <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>

      <div class="min-w-0">
        <div class="hidden items-center gap-1.5 text-[11px] font-medium text-slate-400 sm:flex">
          <span class="capitalize">{{ auth.role || 'Portal' }}</span>
          <span>/</span>
          <span class="truncate text-slate-500">{{ pageTitle || route.meta?.title || 'Workspace' }}</span>
        </div>
        <h1 class="truncate text-sm font-semibold text-slate-900 sm:text-base">
          {{ pageTitle || route.meta?.title || 'Dashboard' }}
        </h1>
      </div>
    </div>

    <!-- Right: Global Quick Search, Notification Bell, Primary CTA -->
    <div class="flex items-center gap-2.5 sm:gap-3">
      <form class="relative hidden md:block" @submit.prevent="handleQuickSearch">
        <svg
          xmlns="http://www.w3.org/2000/svg"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
          aria-hidden="true"
        >
          <circle cx="11" cy="11" r="8" />
          <path d="m21 21-4.3-4.3" />
        </svg>
        <input
          v-model="quickSearch"
          type="search"
          placeholder="Quick search Ticket #, title, phone..."
          class="h-9 w-60 rounded-lg border border-slate-200 bg-slate-50 pr-3 pl-8 text-xs text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none lg:w-72"
        />
      </form>

      <!-- Notification Bell -->
      <div ref="dropdownRef" class="relative">
        <button
          type="button"
          aria-label="Notifications"
          class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
          @click="toggleDropdown"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="h-4 w-4"
            aria-hidden="true"
          >
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
          </svg>
          <span
            v-if="notificationStore.unreadCount > 0"
            class="absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 font-mono text-[10px] font-bold text-white ring-2 ring-white"
          >
            {{ notificationStore.unreadCount > 99 ? '99+' : notificationStore.unreadCount }}
          </span>
        </button>

        <!-- Dropdown Panel -->
        <div
          v-if="dropdownOpen"
          class="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:w-96"
        >
          <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <div>
              <p class="text-xs font-bold text-slate-900">Notifications</p>
              <p class="text-[11px] text-slate-500">
                {{ notificationStore.unreadCount }} unread
              </p>
            </div>
            <button
              v-if="notificationStore.unreadCount > 0"
              type="button"
              class="text-xs font-semibold text-blue-600 hover:underline"
              @click="notificationStore.markAllAsRead()"
            >
              Mark all as read
            </button>
          </div>

          <div class="max-h-80 overflow-y-auto divide-y divide-slate-200">
            <div
              v-if="notificationStore.loading && !notificationStore.notifications.length"
              class="p-6 text-center text-xs text-slate-500"
            >
              Loading notifications...
            </div>

            <div
              v-else-if="!notificationStore.notifications.length"
              class="p-6 text-center text-xs text-slate-500"
            >
              You have no notifications yet.
            </div>

            <button
              v-for="item in notificationStore.notifications"
              :key="item.id"
              type="button"
              class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50"
              :class="!item.is_read ? 'bg-blue-50/50' : 'bg-white'"
              @click="handleNotificationClick(item)"
            >
              <span
                class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                :class="!item.is_read ? 'bg-blue-600' : 'bg-transparent'"
              />
              <div class="min-w-0 flex-1">
                <p
                  class="truncate text-xs"
                  :class="!item.is_read ? 'font-bold text-slate-900' : 'font-medium text-slate-700'"
                >
                  {{ item.title }}
                </p>
                <p class="mt-0.5 line-clamp-2 text-xs text-slate-600">{{ item.message }}</p>
                <p class="mt-1 font-mono text-[10px] text-slate-400">
                  {{ formatTime(item.created_at) }}
                </p>
              </div>
            </button>
          </div>
        </div>
      </div>

      <!-- Role-Specific Primary CTA -->
      <RouterLink
        v-if="primaryCta"
        :to="primaryCta.to"
        class="inline-flex h-9 items-center rounded-lg bg-blue-600 px-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
      >
        {{ primaryCta.label }}
      </RouterLink>
    </div>
  </header>
</template>

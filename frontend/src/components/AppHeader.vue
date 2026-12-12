<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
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

const dropdownOpen = ref(false)
const dropdownRef = ref(null)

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

async function handleLogout() {
  notificationStore.reset()
  await auth.logout()
  router.push('/login')
}

function formatTime(iso) {
  if (!iso) return ''
  return new Date(iso).toLocaleString()
}
</script>

<template>
  <header
    class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-[#E2E8F0] bg-white px-4 sm:px-6"
  >
    <div class="flex items-center gap-3">
      <button
        type="button"
        class="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-slate-700 lg:hidden"
        @click="emit('open-mobile-menu')"
      >
        Menu
      </button>
      <h1 class="text-sm font-semibold text-slate-900">
        {{ pageTitle || route.meta?.title || 'Dashboard' }}
      </h1>
    </div>

    <div class="flex items-center gap-3">
      <!-- Notification Bell -->
      <div ref="dropdownRef" class="relative">
        <button
          type="button"
          aria-label="Notifications"
          class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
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
            class="absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 font-mono text-[10px] font-bold text-white"
          >
            {{ notificationStore.unreadCount > 99 ? '99+' : notificationStore.unreadCount }}
          </span>
        </button>

        <!-- Dropdown Panel -->
        <div
          v-if="dropdownOpen"
          class="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-xl sm:w-96"
        >
          <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
            <div>
              <p class="text-xs font-bold text-slate-900">Notifications</p>
              <p class="text-[11px] text-slate-500">
                {{ notificationStore.unreadCount }} unread
              </p>
            </div>
            <button
              v-if="notificationStore.unreadCount > 0"
              type="button"
              class="text-xs font-semibold text-[#2563EB] hover:underline"
              @click="notificationStore.markAllAsRead()"
            >
              Mark all as read
            </button>
          </div>

          <div class="max-h-80 overflow-y-auto divide-y divide-[#E2E8F0]">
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
                :class="!item.is_read ? 'bg-[#2563EB]' : 'bg-transparent'"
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

      <span class="hidden font-mono text-xs text-slate-500 sm:inline">
        {{ auth.user?.phone || auth.user?.email }}
      </span>
      <button
        type="button"
        class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-200"
        @click="handleLogout"
      >
        Sign out
      </button>
    </div>
  </header>
</template>

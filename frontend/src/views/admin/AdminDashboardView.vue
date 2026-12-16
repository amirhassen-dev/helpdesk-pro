<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboards'

const auth = useAuthStore()
const dashboardStore = useDashboardStore()
const hoveredCategory = ref(null)

const data = computed(() => dashboardStore.adminData)
const kpis = computed(() => data.value?.kpis || {})

const statusMeta = {
  open: { label: 'Open', bar: 'bg-blue-500' },
  assigned: { label: 'Assigned', bar: 'bg-indigo-500' },
  in_progress: { label: 'In Progress', bar: 'bg-amber-500' },
  waiting_for_requester: { label: 'Waiting for Requester', bar: 'bg-sky-500' },
  waiting_for_visit: { label: 'Waiting for Visit', bar: 'bg-purple-500' },
  resolved: { label: 'Resolved', bar: 'bg-emerald-500' },
  closed: { label: 'Closed', bar: 'bg-slate-500' },
  reopened: { label: 'Reopened', bar: 'bg-rose-500' },
  cancelled: { label: 'Cancelled', bar: 'bg-red-400' },
}

const statusChartRows = computed(() => {
  const rows = data.value?.tickets_by_status || []
  const max = Math.max(1, ...rows.map((r) => r.count))
  const total = Math.max(
    1,
    rows.reduce((sum, r) => sum + Number(r.count || 0), 0)
  )
  return rows.map((row) => ({
    ...row,
    label: statusMeta[row.status]?.label || row.status.replace(/_/g, ' '),
    barClass: statusMeta[row.status]?.bar || 'bg-blue-600',
    widthPct: row.count > 0 ? Math.max(4, Math.round((row.count / max) * 100)) : 0,
    sharePct: Math.round((row.count / total) * 100),
  }))
})

const palette = [
  '#2563EB',
  '#059669',
  '#D97706',
  '#7C3AED',
  '#0891B2',
  '#DC2626',
  '#4F46E5',
  '#64748B',
]

const categoryTotal = computed(() =>
  (data.value?.tickets_by_category || []).reduce((sum, item) => sum + Number(item.count || 0), 0)
)

const donutSlices = computed(() => {
  const rows = data.value?.tickets_by_category || []
  const total = categoryTotal.value
  const radius = 58
  const circumference = 2 * Math.PI * radius
  let offset = 0

  return rows.map((row, idx) => {
    const count = Number(row.count || 0)
    const ratio = total > 0 ? count / total : 0
    const length = ratio * circumference
    const slice = {
      category_name: row.category_name,
      count,
      percentage: total > 0 ? Math.round(ratio * 100) : 0,
      color: palette[idx % palette.length],
      dashArray: `${length} ${Math.max(0, circumference - length)}`,
      dashOffset: -offset,
    }
    offset += length
    return slice
  })
})

function formatMoney(amount) {
  return `${Number(amount || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} ETB`
}

onMounted(() => {
  dashboardStore.fetchAdminDashboard()
})
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <!-- Page Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <p class="font-mono text-xs font-semibold uppercase tracking-wider text-blue-600">
            Admin Control Center · {{ auth.userType }}
          </p>
          <h2 class="mt-0.5 text-2xl font-semibold tracking-tight text-slate-900">
            Operations &amp; Revenue Overview
          </h2>
        </div>

        <div class="flex flex-wrap gap-2">
          <RouterLink
            to="/admin/tickets?unassigned=true"
            class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
          >
            Dispatch Queue
          </RouterLink>
          <RouterLink
            to="/admin/reports"
            class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
          >
            Reports &amp; CSV Export
          </RouterLink>
        </div>
      </div>

      <LoadingSkeleton v-if="dashboardStore.loading && !data" variant="kpis" :rows="4" />

      <div
        v-else-if="dashboardStore.error && !data"
        class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700"
      >
        {{ dashboardStore.error }}
      </div>

      <template v-else-if="data">
        <!-- 5 KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Total Tickets
              </p>
              <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                </svg>
              </span>
            </div>
            <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
              {{ kpis.total_tickets ?? 0 }}
            </p>
            <p class="mt-1.5 text-xs text-slate-500">
              <span class="font-mono font-semibold text-slate-700">{{ kpis.internal_count ?? 0 }}</span>
              Internal ·
              <span class="font-mono font-semibold text-indigo-700">{{ kpis.external_count ?? 0 }}</span>
              External
            </p>
          </div>

          <RouterLink
            to="/admin/tickets?unassigned=true"
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-400"
          >
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Unassigned
              </p>
              <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <circle cx="12" cy="12" r="10" />
                  <path d="M12 8v4l3 3" />
                </svg>
              </span>
            </div>
            <p
              class="mt-2 font-mono text-2xl font-bold"
              :class="(kpis.unassigned_tickets_count || 0) > 0 ? 'text-amber-600' : 'text-slate-900'"
            >
              {{ kpis.unassigned_tickets_count ?? 0 }}
            </p>
            <p class="mt-1.5 text-xs font-medium text-blue-600">Smart dispatch →</p>
          </RouterLink>

          <RouterLink
            to="/admin/quotations"
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-400"
          >
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Pending Quotes
              </p>
              <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                  <path d="M14 2v6h6" />
                </svg>
              </span>
            </div>
            <p
              class="mt-2 font-mono text-2xl font-bold"
              :class="(kpis.pending_quotations_count || 0) > 0 ? 'text-blue-600' : 'text-slate-900'"
            >
              {{ kpis.pending_quotations_count ?? 0 }}
            </p>
            <p class="mt-1.5 text-xs text-slate-500">Awaiting approval →</p>
          </RouterLink>

          <RouterLink
            to="/admin/payments"
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-400"
          >
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Pending Payments
              </p>
              <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <rect width="20" height="14" x="2" y="5" rx="2" />
                  <path d="M2 10h20" />
                </svg>
              </span>
            </div>
            <p
              class="mt-2 font-mono text-2xl font-bold"
              :class="(kpis.pending_payments_count || 0) > 0 ? 'text-amber-600' : 'text-slate-900'"
            >
              {{ kpis.pending_payments_count ?? 0 }}
            </p>
            <p class="mt-1.5 text-xs text-slate-500">Proofs to verify →</p>
          </RouterLink>

          <RouterLink
            to="/admin/reports"
            class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm transition hover:border-emerald-400"
          >
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                Verified Revenue
              </p>
              <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                  <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                </svg>
              </span>
            </div>
            <p class="mt-2 font-mono text-xl font-bold text-emerald-800">
              {{ formatMoney(kpis.total_verified_revenue) }}
            </p>
            <p class="mt-1.5 text-xs text-emerald-700">Paid &amp; verified only →</p>
          </RouterLink>
        </div>

        <!-- Charts Row -->
        <div class="grid gap-6 lg:grid-cols-2">
          <!-- Tickets by Status (Horizontal Bar Chart) -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-slate-900">Tickets by Status</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                  Live lifecycle distribution across all helpdesk tickets.
                </p>
              </div>
              <span class="font-mono text-xs text-slate-500">{{ kpis.total_tickets ?? 0 }} total</span>
            </div>

            <EmptyState
              v-if="(kpis.total_tickets ?? 0) === 0"
              title="No tickets submitted yet"
              description="Status distribution bars will populate automatically as tickets are created."
            />

            <div v-else class="mt-5 space-y-3">
              <div v-for="row in statusChartRows" :key="row.status" class="space-y-1">
                <div class="flex items-center justify-between text-xs">
                  <span class="font-medium capitalize text-slate-700">{{ row.label }}</span>
                  <span class="font-mono text-slate-600">
                    <strong class="text-slate-900">{{ row.count }}</strong>
                    <span class="ml-1 text-[11px] text-slate-400">({{ row.sharePct }}%)</span>
                  </span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="row.barClass"
                    :style="{ width: `${row.widthPct}%` }"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- Tickets by Category (SVG Donut Chart) -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
              <h3 class="text-base font-semibold text-slate-900">Tickets by Category</h3>
              <p class="mt-0.5 text-xs text-slate-500">
                Breakdown by technical support domain.
              </p>
            </div>

            <EmptyState
              v-if="donutSlices.length === 0 || categoryTotal === 0"
              title="No ticket data to chart yet"
              description="Category breakdown will display here once tickets are logged."
            />

            <div v-else class="mt-5 grid items-center gap-6 sm:grid-cols-12">
              <div class="flex justify-center sm:col-span-5">
                <div class="relative h-44 w-44">
                  <svg viewBox="0 0 160 160" class="h-full w-full -rotate-90">
                    <circle
                      cx="80"
                      cy="80"
                      r="58"
                      fill="transparent"
                      stroke="#E2E8F0"
                      stroke-width="20"
                    />
                    <circle
                      v-for="slice in donutSlices"
                      :key="slice.category_name"
                      cx="80"
                      cy="80"
                      r="58"
                      fill="transparent"
                      :stroke="slice.color"
                      stroke-width="20"
                      :stroke-dasharray="slice.dashArray"
                      :stroke-dashoffset="slice.dashOffset"
                      class="cursor-pointer transition-opacity"
                      :class="
                        hoveredCategory && hoveredCategory.category_name !== slice.category_name
                          ? 'opacity-35'
                          : 'opacity-100'
                      "
                      @mouseenter="hoveredCategory = slice"
                      @mouseleave="hoveredCategory = null"
                    />
                  </svg>
                  <div
                    class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center"
                  >
                    <p class="font-mono text-xl font-bold text-slate-900">
                      {{ hoveredCategory ? hoveredCategory.count : categoryTotal }}
                    </p>
                    <p class="max-w-[90px] truncate text-[11px] font-medium text-slate-500">
                      {{ hoveredCategory ? hoveredCategory.category_name : 'All Tickets' }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="space-y-2 sm:col-span-7">
                <div
                  v-for="slice in donutSlices"
                  :key="slice.category_name"
                  class="flex items-center justify-between rounded-lg border border-transparent px-2.5 py-1.5 text-xs transition hover:border-slate-200 hover:bg-slate-50"
                  @mouseenter="hoveredCategory = slice"
                  @mouseleave="hoveredCategory = null"
                >
                  <div class="flex min-w-0 items-center gap-2">
                    <span
                      class="h-2.5 w-2.5 shrink-0 rounded-full"
                      :style="{ backgroundColor: slice.color }"
                    />
                    <span class="truncate font-medium text-slate-700">
                      {{ slice.category_name }}
                    </span>
                  </div>
                  <div class="shrink-0 font-mono text-slate-600">
                    <strong class="text-slate-900">{{ slice.count }}</strong>
                    <span class="ml-1 text-[11px] text-slate-400">({{ slice.percentage }}%)</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Bottom Action Queues -->
        <div class="grid gap-6 lg:grid-cols-2">
          <!-- Unassigned Tickets Queue -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-slate-900">Unassigned Tickets</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                  Latest incoming tickets awaiting skill-based agent matching.
                </p>
              </div>
              <RouterLink
                to="/admin/tickets?unassigned=true"
                class="text-xs font-semibold text-blue-600 hover:underline"
              >
                View All →
              </RouterLink>
            </div>

            <EmptyState
              v-if="!data.recent_unassigned_tickets?.length"
              title="All active tickets are assigned"
              description="New incoming tickets waiting for dispatch will show up here."
            />

            <ul v-else class="mt-4 divide-y divide-slate-200">
              <li
                v-for="ticket in data.recent_unassigned_tickets"
                :key="ticket.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-blue-600">
                      {{ ticket.ticket_number }}
                    </span>
                    <PriorityBadge :priority="ticket.priority" />
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">
                      {{ ticket.category?.name }}
                    </span>
                  </div>
                  <p class="mt-1 truncate text-sm font-medium text-slate-900">
                    {{ ticket.title }}
                  </p>
                  <p class="text-xs text-slate-500">
                    {{ ticket.requester?.name }} ·
                    <span class="uppercase">{{ ticket.ticket_scope }}</span>
                  </p>
                </div>

                <RouterLink
                  :to="`/admin/tickets?assign=${ticket.id}`"
                  class="shrink-0 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
                >
                  Smart Assign
                </RouterLink>
              </li>
            </ul>
          </div>

          <!-- Payments Awaiting Verification Queue -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-slate-900">Payments Awaiting Verification</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                  Customer proofs waiting for Admin approval to unlock work.
                </p>
              </div>
              <RouterLink
                to="/admin/payments"
                class="text-xs font-semibold text-blue-600 hover:underline"
              >
                Review Queue →
              </RouterLink>
            </div>

            <EmptyState
              v-if="!data.recent_pending_payments?.length"
              title="No pending payment proofs"
              description="Customer bank transfer and Telebirr proofs will queue here for verification."
            />

            <ul v-else class="mt-4 divide-y divide-slate-200">
              <li
                v-for="payment in data.recent_pending_payments"
                :key="payment.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-blue-600">
                      {{ payment.ticket?.ticket_number || `Ticket #${payment.ticket_id}` }}
                    </span>
                    <span
                      class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-amber-800"
                    >
                      {{ String(payment.payment_method || 'pending').replace('_', ' ') }}
                    </span>
                  </div>
                  <p class="mt-1 truncate text-xs text-slate-700">
                    {{ payment.ticket?.requester?.name || 'Customer' }} · Ref:
                    <span class="font-mono">{{ payment.transaction_reference || 'N/A' }}</span>
                  </p>
                </div>

                <div class="flex items-center gap-3">
                  <span class="font-mono text-xs font-bold text-slate-900">
                    {{ formatMoney(payment.total_amount) }}
                  </span>
                  <RouterLink
                    to="/admin/payments"
                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                  >
                    Verify
                  </RouterLink>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </template>
    </div>
  </AppShell>
</template>

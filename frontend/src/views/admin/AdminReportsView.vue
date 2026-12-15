<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import { useAdminReportStore } from '@/stores/adminReports'
import { useToastStore } from '@/stores/toast'

const store = useAdminReportStore()
const toast = useToastStore()

const today = new Date()
const thirtyDaysAgo = new Date(today.getTime() - 29 * 86400000)

const filters = reactive({
  from_date: thirtyDaysAgo.toISOString().split('T')[0],
  to_date: today.toISOString().split('T')[0],
})

const activeTab = ref('tickets') // 'tickets' | 'agents' | 'revenue'

const volume = computed(() => store.reports?.ticket_volume || {})
const agentRows = computed(() => store.reports?.agent_performance || [])
const finance = computed(() => store.reports?.financial_summary || {})

async function loadReports() {
  try {
    await store.fetchReports({ ...filters })
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to generate reports.', 'error')
  }
}

async function handleExportCsv() {
  try {
    await store.exportCsv({
      type: activeTab.value,
      from_date: filters.from_date,
      to_date: filters.to_date,
    })
    toast.show('CSV report exported successfully.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to export CSV.', 'error')
  }
}

function formatMoney(amount) {
  return `${Number(amount || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} ETB`
}

function formatMinutes(minutes) {
  const total = Number(minutes || 0)
  const hrs = Math.floor(total / 60)
  const mins = total % 60
  return hrs > 0 ? `${hrs}h ${mins}m` : `${mins}m`
}

onMounted(loadReports)
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <!-- Top Toolbar -->
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h2 class="text-2xl font-semibold tracking-tight text-slate-900">
            Analytics Reports &amp; CSV Export
          </h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Track ticket volume, engineering performance, and verified revenue over any date range.
          </p>
        </div>

        <form
          class="flex flex-wrap items-end gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm"
          @submit.prevent="loadReports"
        >
          <div>
            <label class="block text-[11px] font-medium text-slate-600">From Date</label>
            <input
              v-model="filters.from_date"
              type="date"
              class="mt-1 rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs text-slate-900 focus:border-[#2563EB] focus:outline-none"
            />
          </div>
          <div>
            <label class="block text-[11px] font-medium text-slate-600">To Date</label>
            <input
              v-model="filters.to_date"
              type="date"
              class="mt-1 rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs text-slate-900 focus:border-[#2563EB] focus:outline-none"
            />
          </div>
          <button
            type="submit"
            :disabled="store.loading"
            class="rounded-lg bg-[#2563EB] px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
          >
            {{ store.loading ? 'Loading...' : 'Apply' }}
          </button>
          <button
            type="button"
            :disabled="store.exporting"
            class="rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:opacity-50"
            @click="handleExportCsv"
          >
            {{ store.exporting ? 'Exporting...' : 'Export CSV' }}
          </button>
        </form>
      </div>

      <!-- Report Tabs -->
      <div class="flex flex-wrap gap-2 border-b border-[#E2E8F0]">
        <button
          type="button"
          class="border-b-2 px-4 py-2.5 text-sm font-semibold transition"
          :class="
            activeTab === 'tickets'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-slate-600 hover:text-slate-900'
          "
          @click="activeTab = 'tickets'"
        >
          Ticket Volume
        </button>
        <button
          type="button"
          class="border-b-2 px-4 py-2.5 text-sm font-semibold transition"
          :class="
            activeTab === 'agents'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-slate-600 hover:text-slate-900'
          "
          @click="activeTab = 'agents'"
        >
          Agent Performance
        </button>
        <button
          type="button"
          class="border-b-2 px-4 py-2.5 text-sm font-semibold transition"
          :class="
            activeTab === 'revenue'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-slate-600 hover:text-slate-900'
          "
          @click="activeTab = 'revenue'"
        >
          Financial &amp; Revenue Summary
        </button>
      </div>

      <LoadingSkeleton v-if="store.loading && !store.reports" variant="kpis" :rows="4" />

      <template v-else-if="store.reports">
        <!-- Tab 1: Ticket Volume -->
        <div v-if="activeTab === 'tickets'" class="space-y-6">
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Total Tickets
              </p>
              <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
                {{ volume.total_tickets ?? 0 }}
              </p>
            </div>
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Internal vs. External
              </p>
              <p class="mt-2 font-mono text-lg font-bold text-slate-900">
                {{ volume.internal_count ?? 0 }} <span class="text-xs font-normal text-slate-500">Int</span>
                ·
                {{ volume.external_count ?? 0 }} <span class="text-xs font-normal text-slate-500">Ext</span>
              </p>
            </div>
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Remote Support
              </p>
              <p class="mt-2 font-mono text-2xl font-bold text-[#2563EB]">
                {{ volume.remote_count ?? 0 }}
              </p>
            </div>
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Physical Support
              </p>
              <p class="mt-2 font-mono text-2xl font-bold text-amber-600">
                {{ volume.physical_count ?? 0 }}
              </p>
            </div>
          </div>

          <div class="grid gap-6 lg:grid-cols-2">
            <!-- Status Breakdown Table -->
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
              <div class="border-b border-[#E2E8F0] px-5 py-3.5">
                <h3 class="text-sm font-bold text-slate-900">Breakdown by Status</h3>
              </div>
              <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                  <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                      <th class="px-5 py-3">Status</th>
                      <th class="px-5 py-3 text-right">Count</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-[#E2E8F0] bg-white">
                    <tr v-for="row in volume.by_status || []" :key="row.status">
                      <td class="px-5 py-3 text-xs font-medium capitalize text-slate-700">
                        {{ row.status.replace(/_/g, ' ') }}
                      </td>
                      <td class="px-5 py-3 text-right font-mono text-xs font-bold text-slate-900">
                        {{ row.count }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Category Breakdown Table -->
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
              <div class="border-b border-[#E2E8F0] px-5 py-3.5">
                <h3 class="text-sm font-bold text-slate-900">Breakdown by Category</h3>
              </div>
              <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                  <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                      <th class="px-5 py-3">Category</th>
                      <th class="px-5 py-3 text-right">Tickets</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-[#E2E8F0] bg-white">
                    <tr v-for="row in volume.by_category || []" :key="row.category_id">
                      <td class="px-5 py-3 text-xs font-medium text-slate-700">
                        {{ row.category_name }}
                      </td>
                      <td class="px-5 py-3 text-right font-mono text-xs font-bold text-slate-900">
                        {{ row.count }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 2: Agent Performance -->
        <div
          v-else-if="activeTab === 'agents'"
          class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
        >
          <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-base font-semibold text-slate-900">Agent Performance Leaderboard</h3>
            <p class="mt-0.5 text-xs text-slate-500">
              Assigned tickets, resolutions, average turnaround hours, and logged work time.
            </p>
          </div>

          <EmptyState
            v-if="!agentRows.length"
            title="No active agents in report period"
            description="Assign and resolve tickets with active support specialists to view metrics here."
          />

          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
              <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-3.5">Agent</th>
                  <th class="px-5 py-3.5">Specialization</th>
                  <th class="px-5 py-3.5 text-right">Assigned</th>
                  <th class="px-5 py-3.5 text-right">Resolved</th>
                  <th class="px-5 py-3.5 text-right">Avg Resolution</th>
                  <th class="px-5 py-3.5 text-right">Work Log Time</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#E2E8F0] bg-white">
                <tr v-for="row in agentRows" :key="row.agent_id" class="hover:bg-slate-50/70">
                  <td class="px-5 py-4">
                    <p class="font-semibold text-slate-900">{{ row.name }}</p>
                    <p class="text-xs text-slate-500">{{ row.email }}</p>
                  </td>
                  <td class="px-5 py-4 text-xs text-slate-700">{{ row.specialization_title }}</td>
                  <td class="px-5 py-4 text-right font-mono text-xs font-semibold text-slate-900">
                    {{ row.assigned_count }}
                  </td>
                  <td class="px-5 py-4 text-right font-mono text-xs font-semibold text-emerald-700">
                    {{ row.resolved_count }}
                  </td>
                  <td class="px-5 py-4 text-right font-mono text-xs text-slate-700">
                    {{ row.resolved_count > 0 ? `${row.avg_resolution_hours} hrs` : '—' }}
                  </td>
                  <td class="px-5 py-4 text-right font-mono text-xs font-semibold text-[#2563EB]">
                    {{ formatMinutes(row.total_work_log_minutes) }}
                    <span class="text-[11px] font-normal text-slate-400">
                      ({{ row.total_work_log_minutes }}m)
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Tab 3: Financial & Revenue Summary -->
        <div v-else class="space-y-6">
          <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                Total Verified Revenue (Paid)
              </p>
              <p class="mt-2 font-mono text-2xl font-bold text-emerald-900">
                {{ formatMoney(finance.total_verified_revenue) }}
              </p>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">
                Pending Verification Amount
              </p>
              <p class="mt-2 font-mono text-2xl font-bold text-amber-900">
                {{ formatMoney(finance.pending_verification_amount) }}
              </p>
            </div>
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Unpaid Approved Quotations
              </p>
              <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
                {{ formatMoney(finance.unpaid_approved_quotations_amount) }}
              </p>
            </div>
          </div>

          <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-6 py-4">
              <h3 class="text-sm font-bold text-slate-900">Verified Revenue by Payment Method</h3>
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="px-5 py-3.5">Payment Method</th>
                    <th class="px-5 py-3.5 text-right">Verified Transactions</th>
                    <th class="px-5 py-3.5 text-right">Revenue (ETB)</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] bg-white">
                  <tr v-for="row in finance.revenue_by_method || []" :key="row.payment_method">
                    <td class="px-5 py-3.5 font-semibold uppercase text-slate-800">
                      {{ row.payment_method.replace('_', ' ') }}
                    </td>
                    <td class="px-5 py-3.5 text-right font-mono text-xs text-slate-700">
                      {{ row.transactions_count }}
                    </td>
                    <td class="px-5 py-3.5 text-right font-mono text-xs font-bold text-emerald-700">
                      {{ formatMoney(row.total_amount) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </template>
    </div>
  </AppShell>
</template>

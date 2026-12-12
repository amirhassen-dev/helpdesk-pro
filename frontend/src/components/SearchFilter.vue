<script setup>
import { onBeforeUnmount, watch } from 'vue'

defineProps({
  categories: { type: Array, default: () => [] },
  showScope: { type: Boolean, default: false },
  showUnassigned: { type: Boolean, default: false },
})

const search = defineModel('search', { type: String, default: '' })
const scope = defineModel('scope', { type: String, default: '' })
const status = defineModel('status', { type: String, default: '' })
const paymentStatus = defineModel('paymentStatus', { type: String, default: '' })
const priority = defineModel('priority', { type: String, default: '' })
const categoryId = defineModel('categoryId', { type: [String, Number], default: '' })
const unassigned = defineModel('unassigned', { type: Boolean, default: false })
const fromDate = defineModel('fromDate', { type: String, default: '' })
const toDate = defineModel('toDate', { type: String, default: '' })

const emit = defineEmits(['apply', 'reset'])

const statusOptions = [
  { value: 'open', label: 'Open' },
  { value: 'assigned', label: 'Assigned' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'waiting_for_requester', label: 'Waiting for Requester' },
  { value: 'waiting_for_visit', label: 'Waiting for Visit' },
  { value: 'resolved', label: 'Resolved' },
  { value: 'closed', label: 'Closed' },
  { value: 'reopened', label: 'Reopened' },
  { value: 'cancelled', label: 'Cancelled' },
]

const paymentStatusOptions = [
  { value: 'unpaid', label: 'Unpaid' },
  { value: 'pending_verification', label: 'Pending Verification' },
  { value: 'paid', label: 'Paid' },
  { value: 'rejected', label: 'Rejected' },
  { value: 'not_required', label: 'Not Required (Internal)' },
]

const priorityOptions = [
  { value: 'critical', label: 'Critical' },
  { value: 'high', label: 'High' },
  { value: 'medium', label: 'Medium' },
  { value: 'low', label: 'Low' },
]

let searchTimer = null
let skipNextSearchDebounce = false

watch(search, () => {
  if (skipNextSearchDebounce) {
    skipNextSearchDebounce = false
    return
  }
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    emit('apply')
  }, 300)
})

function handleReset() {
  clearTimeout(searchTimer)
  if (search.value !== '') {
    skipNextSearchDebounce = true
  }
  emit('reset')
}

onBeforeUnmount(() => {
  clearTimeout(searchTimer)
})
</script>

<template>
  <form
    class="rounded-xl border border-[#E2E8F0] bg-white p-4"
    @submit.prevent="emit('apply')"
  >
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
      <div :class="showScope ? 'lg:col-span-2' : 'lg:col-span-2'">
        <label class="block text-xs font-medium text-slate-600">
          Search Ticket #, Title, Description, or Phone
        </label>
        <input
          v-model="search"
          type="text"
          placeholder="TKT-2026-00001, keyword, or +251..."
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        />
      </div>

      <div v-if="showScope">
        <label class="block text-xs font-medium text-slate-600">Scope</label>
        <select
          v-model="scope"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        >
          <option value="">All Scopes</option>
          <option value="internal">Internal</option>
          <option value="external">External</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Status</label>
        <select
          v-model="status"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        >
          <option value="">All Statuses</option>
          <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Payment Status</label>
        <select
          v-model="paymentStatus"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        >
          <option value="">All Payment States</option>
          <option v-for="opt in paymentStatusOptions" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Priority</label>
        <select
          v-model="priority"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        >
          <option value="">All Priorities</option>
          <option v-for="opt in priorityOptions" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>
      </div>

      <div v-if="!showScope">
        <label class="block text-xs font-medium text-slate-600">Category</label>
        <select
          v-model="categoryId"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        >
          <option value="">All Categories</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>
    </div>

    <div class="mt-3 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-6">
      <div v-if="showScope">
        <label class="block text-xs font-medium text-slate-600">Category</label>
        <select
          v-model="categoryId"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        >
          <option value="">All Categories</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">From Date</label>
        <input
          v-model="fromDate"
          type="date"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        />
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">To Date</label>
        <input
          v-model="toDate"
          type="date"
          class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none"
          @change="emit('apply')"
        />
      </div>

      <div v-if="showUnassigned" class="flex items-center pb-2">
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700">
          <input
            v-model="unassigned"
            type="checkbox"
            class="rounded border-slate-300 text-[#2563EB]"
            @change="emit('apply')"
          />
          Unassigned Only
        </label>
      </div>

      <div
        class="flex justify-end gap-2"
        :class="showScope && showUnassigned ? 'lg:col-span-2' : showScope ? 'lg:col-span-3' : 'lg:col-span-4'"
      >
        <button
          type="button"
          class="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
          @click="handleReset"
        >
          Clear Filters
        </button>
        <button
          type="submit"
          class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
        >
          Apply
        </button>
      </div>
    </div>
  </form>
</template>

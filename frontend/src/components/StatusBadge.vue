<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    open: { label: 'Open', cls: 'bg-blue-50 text-[#2563EB] ring-blue-200' },
    assigned: { label: 'Assigned', cls: 'bg-indigo-50 text-indigo-700 ring-indigo-200' },
    in_progress: { label: 'In Progress', cls: 'bg-amber-50 text-amber-700 ring-amber-200' },
    waiting_for_requester: {
      label: 'Waiting for Requester',
      cls: 'bg-orange-50 text-orange-700 ring-orange-200',
    },
    waiting_for_visit: {
      label: 'Waiting for Visit',
      cls: 'bg-purple-50 text-purple-700 ring-purple-200',
    },
    resolved: { label: 'Resolved', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    closed: { label: 'Closed', cls: 'bg-slate-100 text-slate-700 ring-slate-200' },
    reopened: { label: 'Reopened', cls: 'bg-rose-50 text-rose-700 ring-rose-200' },
    cancelled: { label: 'Cancelled', cls: 'bg-slate-100 text-slate-500 ring-slate-200' },
  }

  return map[props.status] || {
    label: props.status,
    cls: 'bg-slate-100 text-slate-700 ring-slate-200',
  }
})
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1"
    :class="config.cls"
  >
    {{ config.label }}
  </span>
</template>

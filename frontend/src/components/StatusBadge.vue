<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    open: { label: 'Open', cls: 'bg-blue-50 text-blue-700 ring-blue-200', dot: 'bg-blue-600' },
    assigned: { label: 'Assigned', cls: 'bg-indigo-50 text-indigo-700 ring-indigo-200', dot: 'bg-indigo-600' },
    in_progress: { label: 'In Progress', cls: 'bg-amber-50 text-amber-700 ring-amber-200', dot: 'bg-amber-600' },
    waiting_for_requester: {
      label: 'Waiting for Requester',
      cls: 'bg-sky-50 text-sky-700 ring-sky-200',
      dot: 'bg-sky-600',
    },
    waiting_for_visit: {
      label: 'Waiting for Visit',
      cls: 'bg-purple-50 text-purple-700 ring-purple-200',
      dot: 'bg-purple-600',
    },
    resolved: { label: 'Resolved', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-600' },
    closed: { label: 'Closed', cls: 'bg-slate-100 text-slate-700 ring-slate-200', dot: 'bg-slate-500' },
    reopened: { label: 'Reopened', cls: 'bg-rose-50 text-rose-700 ring-rose-200', dot: 'bg-rose-600' },
    cancelled: { label: 'Cancelled', cls: 'bg-red-50 text-red-700 ring-red-200', dot: 'bg-red-600' },
  }

  return map[props.status] || {
    label: props.status,
    cls: 'bg-slate-100 text-slate-700 ring-slate-200',
    dot: 'bg-slate-500',
  }
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1"
    :class="config.cls"
  >
    <span class="h-1.5 w-1.5 rounded-full" :class="config.dot" aria-hidden="true" />
    {{ config.label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    requested: { label: 'Requested', cls: 'bg-blue-50 text-[#2563EB] ring-blue-200' },
    scheduled: { label: 'Scheduled', cls: 'bg-blue-50 text-[#2563EB] ring-blue-200' },
    confirmed: { label: 'Confirmed', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    rescheduled: { label: 'Rescheduled', cls: 'bg-amber-50 text-amber-700 ring-amber-200' },
    completed: { label: 'Completed', cls: 'bg-slate-100 text-slate-700 ring-slate-200' },
    cancelled: { label: 'Cancelled', cls: 'bg-red-50 text-red-700 ring-red-200' },
  }

  return (
    map[props.status] || {
      label: props.status,
      cls: 'bg-slate-100 text-slate-700 ring-slate-200',
    }
  )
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

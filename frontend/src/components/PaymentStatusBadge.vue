<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    not_required: {
      label: 'Not Required (Internal)',
      cls: 'bg-blue-50/70 text-slate-700 ring-blue-200/80',
    },
    unpaid: { label: 'Unpaid', cls: 'bg-slate-100 text-slate-700 ring-slate-200' },
    pending_verification: {
      label: 'Pending Verification',
      cls: 'bg-amber-50 text-amber-800 ring-amber-200',
    },
    paid: { label: 'Paid', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    rejected: { label: 'Rejected', cls: 'bg-red-50 text-red-700 ring-red-200' },
    refunded: { label: 'Refunded', cls: 'bg-purple-50 text-purple-700 ring-purple-200' },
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

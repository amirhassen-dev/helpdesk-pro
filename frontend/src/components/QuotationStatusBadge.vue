<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    draft: { label: 'Draft', cls: 'bg-slate-100 text-slate-700 ring-slate-200' },
    pending_admin: {
      label: 'Pending Admin Approval',
      cls: 'bg-amber-50 text-amber-800 ring-amber-200',
    },
    pending_customer: {
      label: 'Waiting for Customer',
      cls: 'bg-blue-50 text-[#2563EB] ring-blue-200',
    },
    approved: { label: 'Approved', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    rejected: { label: 'Rejected', cls: 'bg-red-50 text-red-700 ring-red-200' },
    expired: { label: 'Expired', cls: 'bg-slate-100 text-slate-500 ring-slate-200' },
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

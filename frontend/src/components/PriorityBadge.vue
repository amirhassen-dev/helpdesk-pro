<script setup>
import { computed } from 'vue'

const props = defineProps({
  priority: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    low: { label: 'Low', cls: 'bg-slate-100 text-slate-600 ring-slate-200', critical: false },
    medium: { label: 'Medium', cls: 'bg-blue-50 text-blue-700 ring-blue-200', critical: false },
    high: { label: 'High', cls: 'bg-orange-50 text-orange-700 ring-orange-200', critical: false },
    critical: {
      label: 'Critical',
      cls: 'bg-red-50 text-red-700 ring-red-200 font-semibold',
      critical: true,
    },
  }

  return map[props.priority] || {
    label: props.priority,
    cls: 'bg-slate-100 text-slate-600 ring-slate-200',
    critical: false,
  }
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1"
    :class="config.cls"
  >
    <span
      v-if="config.critical"
      class="h-1.5 w-1.5 animate-pulse rounded-full bg-red-600"
      aria-hidden="true"
    />
    {{ config.label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  priority: { type: String, required: true },
})

const config = computed(() => {
  const map = {
    low: { label: 'Low', cls: 'bg-slate-100 text-slate-600 ring-slate-200' },
    medium: { label: 'Medium', cls: 'bg-sky-50 text-sky-700 ring-sky-200' },
    high: { label: 'High', cls: 'bg-amber-50 text-amber-700 ring-amber-200' },
    critical: { label: 'Critical', cls: 'bg-red-50 text-red-700 ring-red-200 font-semibold' },
  }

  return map[props.priority] || {
    label: props.priority,
    cls: 'bg-slate-100 text-slate-600 ring-slate-200',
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

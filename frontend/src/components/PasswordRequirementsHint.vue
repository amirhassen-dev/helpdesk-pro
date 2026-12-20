<script setup>
import { computed } from 'vue'
import { getPasswordChecklist } from '@/utils/validation'

const props = defineProps({
  password: { type: String, default: '' },
})

const checklist = computed(() => getPasswordChecklist(props.password))

const rules = computed(() => [
  { key: 'minLength', label: '8+', met: checklist.value.minLength },
  { key: 'upper', label: 'A-Z', met: checklist.value.upper },
  { key: 'lower', label: 'a-z', met: checklist.value.lower },
  { key: 'number', label: '0-9', met: checklist.value.number },
  { key: 'symbol', label: '!@#', met: checklist.value.symbol },
])

const metCount = computed(() => rules.value.filter((rule) => rule.met).length)

const filledSegments = computed(() => {
  if (metCount.value === 0) return 0
  if (metCount.value === 1) return 1
  if (metCount.value === 2) return 2
  if (metCount.value <= 4) return 3
  return 4
})

const barColorClass = computed(() => {
  if (filledSegments.value === 1) return 'bg-red-500'
  if (filledSegments.value === 2) return 'bg-orange-500'
  if (filledSegments.value === 3) return 'bg-amber-500'
  if (filledSegments.value === 4) return 'bg-emerald-500'
  return 'bg-slate-200'
})
</script>

<template>
  <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
    <!-- Thin 4-segment strength bar -->
    <div
      class="flex h-1.5 w-24 shrink-0 gap-1 overflow-hidden rounded-full"
      aria-label="Password strength"
    >
      <span
        v-for="seg in 4"
        :key="seg"
        class="h-full flex-1 rounded-full transition-colors duration-200"
        :class="seg <= filledSegments ? barColorClass : 'bg-slate-200'"
      />
    </div>

    <!-- 5 compact inline rule pills -->
    <div class="flex flex-wrap items-center gap-1">
      <span
        v-for="item in rules"
        :key="item.key"
        class="inline-flex items-center rounded-full border px-1.5 py-0.5 text-[10px] leading-none transition-colors duration-150"
        :class="
          item.met
            ? 'border-emerald-200 bg-emerald-50 font-semibold text-emerald-700'
            : 'border-slate-200 bg-slate-50 font-medium text-slate-500'
        "
      >
        {{ item.label }}
      </span>
    </div>
  </div>
</template>

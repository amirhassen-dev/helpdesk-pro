<script setup>
import { computed } from 'vue'
import { getPasswordChecklist } from '@/utils/validation'

const props = defineProps({
  password: { type: String, default: '' },
})

const checklist = computed(() => getPasswordChecklist(props.password))

const rules = computed(() => [
  { key: 'minLength', label: '8–64 chars', met: checklist.value.minLength },
  { key: 'upper', label: 'Uppercase (A-Z)', met: checklist.value.upper },
  { key: 'lower', label: 'Lowercase (a-z)', met: checklist.value.lower },
  { key: 'number', label: 'Number (0-9)', met: checklist.value.number },
  { key: 'symbol', label: 'Special (!@#$...)', met: checklist.value.symbol },
])
</script>

<template>
  <ul class="mt-2 grid grid-cols-2 gap-1.5 text-[11px]">
    <li
      v-for="item in rules"
      :key="item.key"
      class="flex items-center gap-1.5"
      :class="item.met ? 'font-medium text-emerald-700' : 'text-slate-500'"
    >
      <span
        class="inline-flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full text-[9px] font-bold"
        :class="item.met ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400'"
      >
        {{ item.met ? '✓' : '•' }}
      </span>
      <span>{{ item.label }}</span>
    </li>
  </ul>
</template>

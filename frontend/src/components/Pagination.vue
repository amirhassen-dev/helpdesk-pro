<script setup>
import { computed } from 'vue'

const props = defineProps({
  meta: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['page-change'])

const pages = computed(() => {
  const last = props.meta.last_page || 1
  const current = props.meta.current_page || 1
  const items = []
  const start = Math.max(1, current - 2)
  const end = Math.min(last, current + 2)
  for (let p = start; p <= end; p += 1) {
    items.push(p)
  }
  return items
})

function goTo(page) {
  if (page >= 1 && page <= (props.meta.last_page || 1) && page !== props.meta.current_page) {
    emit('page-change', page)
  }
}
</script>

<template>
  <div
    v-if="meta && meta.total > 0"
    class="flex flex-col items-center justify-between gap-3 border-t border-[#E2E8F0] px-5 py-3.5 sm:flex-row"
  >
    <p class="text-xs text-slate-600">
      Showing <span class="font-medium text-slate-900">{{ meta.from || 0 }}</span> to
      <span class="font-medium text-slate-900">{{ meta.to || 0 }}</span> of
      <span class="font-medium text-slate-900">{{ meta.total }}</span> results
    </p>

    <div class="flex items-center gap-1.5">
      <button
        type="button"
        :disabled="meta.current_page <= 1"
        class="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
        @click="goTo(meta.current_page - 1)"
      >
        Previous
      </button>

      <button
        v-for="page in pages"
        :key="page"
        type="button"
        class="rounded-lg border px-2.5 py-1.5 font-mono text-xs font-medium transition"
        :class="
          page === meta.current_page
            ? 'border-[#2563EB] bg-[#2563EB] text-white'
            : 'border-[#E2E8F0] bg-white text-slate-700 hover:bg-slate-50'
        "
        @click="goTo(page)"
      >
        {{ page }}
      </button>

      <button
        type="button"
        :disabled="meta.current_page >= meta.last_page"
        class="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
        @click="goTo(meta.current_page + 1)"
      >
        Next
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  variant: { type: String, default: 'table' }, // 'table' | 'cards' | 'kpis'
  rows: { type: Number, default: 5 },
})
</script>

<template>
  <div v-if="variant === 'kpis'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div
      v-for="i in rows"
      :key="i"
      class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
    >
      <div class="h-3 w-24 animate-pulse rounded bg-slate-200" />
      <div class="mt-3 h-7 w-16 animate-pulse rounded bg-slate-200" />
      <div class="mt-2 h-3 w-32 animate-pulse rounded bg-slate-100" />
    </div>
  </div>

  <div v-else-if="variant === 'cards'" class="grid gap-4 md:grid-cols-2">
    <div
      v-for="i in rows"
      :key="i"
      class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
    >
      <div class="flex justify-between gap-3">
        <div class="space-y-2">
          <div class="h-4 w-40 animate-pulse rounded bg-slate-200" />
          <div class="h-3 w-28 animate-pulse rounded bg-slate-100" />
        </div>
        <div class="h-5 w-16 animate-pulse rounded-full bg-slate-200" />
      </div>
      <div class="mt-4 h-3 w-full animate-pulse rounded bg-slate-100" />
      <div class="mt-2 h-3 w-2/3 animate-pulse rounded bg-slate-100" />
    </div>
  </div>

  <div v-else class="divide-y divide-slate-200 p-5">
    <div v-for="i in rows" :key="i" class="flex items-center justify-between gap-4 py-3.5">
      <div class="flex items-center gap-3">
        <div class="h-4 w-24 animate-pulse rounded bg-slate-200" />
        <div class="h-4 w-48 animate-pulse rounded bg-slate-200" />
      </div>
      <div class="flex items-center gap-2">
        <div class="h-5 w-16 animate-pulse rounded-full bg-slate-100" />
        <div class="h-5 w-20 animate-pulse rounded-full bg-slate-100" />
      </div>
    </div>
  </div>
</template>

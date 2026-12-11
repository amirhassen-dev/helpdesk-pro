<script setup>
import { useToastStore } from '@/stores/toast'

const toastStore = useToastStore()
</script>

<template>
  <div class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2">
    <div
      v-for="toast in toastStore.toasts"
      :key="toast.id"
      class="pointer-events-auto flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm shadow-lg"
      :class="
        toast.type === 'error'
          ? 'border-red-200 bg-red-50 text-red-800'
          : 'border-emerald-200 bg-emerald-50 text-emerald-900'
      "
    >
      <p class="font-medium">{{ toast.message }}</p>
      <button
        type="button"
        class="text-xs font-semibold opacity-70 hover:opacity-100"
        @click="toastStore.dismiss(toast.id)"
      >
        ✕
      </button>
    </div>
  </div>
</template>

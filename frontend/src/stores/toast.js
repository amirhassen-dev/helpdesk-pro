import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useToastStore = defineStore('toast', () => {
  const toasts = ref([])
  let nextId = 1

  function show(message, type = 'success', durationMs = 4000) {
    if (!message) return
    const alreadyVisible = toasts.value.some(
      (item) => item.message === message && item.type === type
    )
    if (alreadyVisible) return

    const id = nextId++
    toasts.value.push({ id, message, type })
    if (durationMs > 0) {
      setTimeout(() => dismiss(id), durationMs)
    }
  }

  function dismiss(id) {
    toasts.value = toasts.value.filter((item) => item.id !== id)
  }

  return { toasts, show, dismiss }
})

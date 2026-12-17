<script setup>
import { computed, ref } from 'vue'
import { sanitizeMultiLine, validateTextLength } from '@/utils/validation'

const props = defineProps({
  open: { type: Boolean, default: false },
  submitting: { type: Boolean, default: false },
  errorMessage: { type: String, default: '' },
})

const emit = defineEmits(['close', 'submit'])
const note = ref('')
const localError = ref('')

const displayError = computed(() => localError.value || props.errorMessage)

function handleSubmit() {
  localError.value = ''
  const err = validateTextLength(note.value, {
    required: true,
    min: 5,
    max: 1000,
    multiline: true,
    label: 'Reopen reason',
  })
  if (err) {
    localError.value = err
    return
  }
  emit('submit', sanitizeMultiLine(note.value))
}
</script>

<template>
  <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-900/45" @click="emit('close')" />
    <div class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xl">
      <div class="flex items-center justify-between">
        <h3 class="text-base font-bold text-slate-900">Reopen Ticket</h3>
        <button
          type="button"
          class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100"
          @click="emit('close')"
        >
          ✕
        </button>
      </div>
      <p class="mt-1 text-xs text-slate-500">
        Provide the reason for reopening this ticket. This will be recorded in the ticket audit
        history.
      </p>

      <form class="mt-4 space-y-4" novalidate @submit.prevent="handleSubmit">
        <div
          v-if="displayError"
          class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
        >
          {{ displayError }}
        </div>

        <div>
          <label class="block text-xs font-medium text-slate-700">Reopen Reason *</label>
          <textarea
            v-model="note"
            rows="3"
            required
            minlength="5"
            maxlength="1000"
            placeholder="Explain why the issue needs further work..."
            class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
          />
        </div>

        <div class="flex justify-end gap-2">
          <button
            type="button"
            class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
            @click="emit('close')"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="submitting"
            class="rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-50"
          >
            {{ submitting ? 'Reopening...' : 'Confirm Reopen' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

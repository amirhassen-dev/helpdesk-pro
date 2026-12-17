<script setup>
import { computed, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'
import { validateUploadFile } from '@/utils/validation'

const props = defineProps({
  ticketId: { type: Number, required: true },
  ticketStatus: { type: String, required: true },
})

const auth = useAuthStore()
const ticketStore = useTicketStore()
const toast = useToastStore()

const isDragging = ref(false)
const uploading = ref(false)
const errorMessage = ref('')
const isClosed = computed(() => props.ticketStatus === 'closed')

function canDelete(attachment) {
  if (auth.role === 'admin') return true
  return !isClosed.value && attachment.user_id === auth.user?.id
}

async function handleFiles(file) {
  if (!file || isClosed.value) return
  errorMessage.value = ''

  const fileErr = validateUploadFile(file, {
    required: true,
    allowedExtensions: ['pdf', 'jpg', 'jpeg', 'png', 'txt'],
    label: 'Attachment',
  })
  if (fileErr) {
    errorMessage.value = fileErr
    return
  }

  uploading.value = true
  try {
    await ticketStore.uploadAttachment(props.ticketId, file)
    toast.show(`Uploaded ${file.name}.`)
  } catch (err) {
    errorMessage.value =
      err.response?.data?.errors?.file?.[0] ||
      err.response?.data?.message ||
      'Unable to upload file.'
  } finally {
    uploading.value = false
  }
}

function onFileChange(event) {
  const file = event.target.files?.[0]
  if (file) {
    handleFiles(file)
    event.target.value = ''
  }
}

function onFileDrop(event) {
  isDragging.value = false
  const file = event.dataTransfer?.files?.[0]
  if (file) {
    handleFiles(file)
  }
}

async function downloadFile(attachment) {
  try {
    await ticketStore.downloadAttachmentBlob(attachment.id, attachment.file_name)
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to download attachment.', 'error')
  }
}

async function removeAttachment(attachment) {
  try {
    await ticketStore.deleteAttachment(attachment.id, props.ticketId)
    toast.show('Attachment deleted.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to delete attachment.', 'error')
  }
}

function formatSize(bytes) {
  if (!bytes) return '0 B'
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`
}
</script>

<template>
  <div class="space-y-4">
    <h3 class="text-sm font-bold text-slate-900">
      Attachments ({{ ticketStore.attachments.length }})
    </h3>

    <div
      v-if="errorMessage"
      class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
    >
      {{ errorMessage }}
    </div>

    <label
      v-if="!isClosed"
      class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-4 text-center transition"
      :class="
        isDragging
          ? 'border-[#2563EB] bg-blue-50'
          : 'border-[#E2E8F0] bg-slate-50 hover:bg-slate-100/70'
      "
      @dragover.prevent="isDragging = true"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="onFileDrop"
    >
      <input
        type="file"
        accept=".pdf,.jpg,.jpeg,.png,.txt"
        :disabled="uploading"
        class="sr-only"
        @change="onFileChange"
      />
      <p class="text-xs font-semibold text-slate-700">
        {{ uploading ? 'Uploading...' : 'Drag & drop file here, or click to upload' }}
      </p>
      <p class="mt-0.5 text-[11px] text-slate-500">PDF, JPG, PNG, TXT — max 5MB</p>
    </label>

    <div
      v-if="!ticketStore.attachments.length"
      class="rounded-lg border border-dashed border-[#E2E8F0] p-4 text-center text-xs text-slate-500"
    >
      No files attached to this ticket.
    </div>

    <ul v-else class="space-y-2">
      <li
        v-for="file in ticketStore.attachments"
        :key="file.id"
        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-xs"
      >
        <div class="min-w-0 flex-1">
          <p class="truncate font-semibold text-slate-900">{{ file.file_name }}</p>
          <p class="mt-0.5 font-mono text-[11px] text-slate-500">
            {{ formatSize(file.file_size) }} · uploaded by {{ file.user?.name || 'User' }}
          </p>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="rounded-lg border border-[#E2E8F0] px-2.5 py-1 text-xs font-semibold text-[#2563EB] hover:bg-blue-50"
            @click="downloadFile(file)"
          >
            Download
          </button>
          <button
            v-if="canDelete(file)"
            type="button"
            class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
            @click="removeAttachment(file)"
          >
            Delete
          </button>
        </div>
      </li>
    </ul>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'

const props = defineProps({
  ticketId: { type: Number, required: true },
  ticketStatus: { type: String, required: true },
  allowInternalToggle: { type: Boolean, default: false },
})

const auth = useAuthStore()
const ticketStore = useTicketStore()
const toast = useToastStore()

const message = ref('')
const isInternal = ref(false)
const submitting = ref(false)
const errorMessage = ref('')

const editingCommentId = ref(null)
const editingMessage = ref('')

const isClosed = computed(() => props.ticketStatus === 'closed')

function canModify(comment) {
  if (isClosed.value) return false
  return auth.role === 'admin' || comment.user_id === auth.user?.id
}

async function submitComment() {
  if (!message.value.trim()) return
  submitting.value = true
  errorMessage.value = ''
  try {
    await ticketStore.createComment(props.ticketId, {
      message: message.value,
      is_internal: props.allowInternalToggle ? isInternal.value : false,
    })
    message.value = ''
    isInternal.value = false
    toast.show('Comment posted.')
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Unable to post comment.'
  } finally {
    submitting.value = false
  }
}

function startEdit(comment) {
  editingCommentId.value = comment.id
  editingMessage.value = comment.message
}

async function saveEdit(commentId) {
  if (!editingMessage.value.trim()) return
  try {
    await ticketStore.updateComment(commentId, props.ticketId, { message: editingMessage.value })
    editingCommentId.value = null
    toast.show('Comment updated.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to update comment.', 'error')
  }
}

async function removeComment(commentId) {
  try {
    await ticketStore.deleteComment(commentId, props.ticketId)
    toast.show('Comment deleted.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to delete comment.', 'error')
  }
}

function formatDateTime(iso) {
  if (!iso) return ''
  return new Date(iso).toLocaleString()
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h3 class="text-sm font-bold text-slate-900">
        Discussion &amp; Comments ({{ ticketStore.comments.length }})
      </h3>
    </div>

    <div
      v-if="!ticketStore.comments.length"
      class="rounded-lg border border-dashed border-[#E2E8F0] p-5 text-center text-xs text-slate-500"
    >
      No comments yet.
    </div>

    <ul v-else class="space-y-3">
      <li
        v-for="comment in ticketStore.comments"
        :key="comment.id"
        class="rounded-xl border p-4"
        :class="
          comment.is_internal
            ? 'border-amber-300 bg-[#FEFCE8]'
            : 'border-[#E2E8F0] bg-white'
        "
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="text-xs font-bold text-slate-900">
              {{ comment.user?.name || 'User' }}
            </span>
            <span
              class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] uppercase text-slate-600"
            >
              {{ comment.user?.role }}
            </span>
            <span
              v-if="comment.is_internal"
              class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-amber-800 ring-1 ring-amber-300"
            >
              Internal Only
            </span>
          </div>

          <div class="flex items-center gap-2">
            <span class="font-mono text-[11px] text-slate-400">
              {{ formatDateTime(comment.created_at) }}
            </span>
            <template v-if="canModify(comment) && editingCommentId !== comment.id">
              <button
                type="button"
                class="text-[11px] font-medium text-slate-500 hover:text-[#2563EB]"
                @click="startEdit(comment)"
              >
                Edit
              </button>
              <button
                type="button"
                class="text-[11px] font-medium text-slate-500 hover:text-red-600"
                @click="removeComment(comment.id)"
              >
                Delete
              </button>
            </template>
          </div>
        </div>

        <div v-if="editingCommentId === comment.id" class="mt-2.5 space-y-2">
          <textarea
            v-model="editingMessage"
            rows="2"
            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
          />
          <div class="flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1 text-xs font-medium text-slate-700"
              @click="editingCommentId = null"
            >
              Cancel
            </button>
            <button
              type="button"
              class="rounded-lg bg-[#2563EB] px-3 py-1 text-xs font-semibold text-white"
              @click="saveEdit(comment.id)"
            >
              Save
            </button>
          </div>
        </div>

        <p v-else class="mt-2 whitespace-pre-line text-sm text-slate-700">
          {{ comment.message }}
        </p>
      </li>
    </ul>

    <!-- Reply Form -->
    <div
      v-if="isClosed"
      class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600"
    >
      This ticket is <strong class="uppercase">closed</strong>. New replies are disabled.
    </div>

    <form
      v-else
      class="space-y-3 rounded-xl border p-4 transition"
      :class="
        allowInternalToggle && isInternal
          ? 'border-amber-300 bg-[#FEFCE8]'
          : 'border-[#E2E8F0] bg-slate-50/70'
      "
      @submit.prevent="submitComment"
    >
      <div v-if="allowInternalToggle" class="flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex rounded-lg bg-white p-0.5 ring-1 ring-[#E2E8F0]">
          <button
            type="button"
            class="rounded-md px-3 py-1 text-xs font-semibold transition"
            :class="!isInternal ? 'bg-[#2563EB] text-white' : 'text-slate-600'"
            @click="isInternal = false"
          >
            Public Reply
          </button>
          <button
            type="button"
            class="rounded-md px-3 py-1 text-xs font-semibold transition"
            :class="isInternal ? 'bg-amber-500 text-white' : 'text-slate-600'"
            @click="isInternal = true"
          >
            Internal Note
          </button>
        </div>

        <span v-if="isInternal" class="text-[11px] font-medium text-amber-800">
          Hidden from Requester · Staff Only
        </span>
      </div>

      <div
        v-if="errorMessage"
        class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
      >
        {{ errorMessage }}
      </div>

      <textarea
        v-model="message"
        rows="3"
        required
        :placeholder="
          allowInternalToggle && isInternal
            ? 'Write an internal technical note visible only to Agents and Admins...'
            : 'Write a reply visible to the customer and assigned specialist...'
        "
        class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
      />

      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="submitting"
          class="rounded-lg px-4 py-2 text-xs font-semibold text-white transition disabled:opacity-50"
          :class="
            allowInternalToggle && isInternal
              ? 'bg-amber-600 hover:bg-amber-700'
              : 'bg-[#2563EB] hover:bg-blue-700'
          "
        >
          {{
            submitting
              ? 'Posting...'
              : allowInternalToggle && isInternal
                ? 'Save Internal Note'
                : 'Send Public Reply'
          }}
        </button>
      </div>
    </form>
  </div>
</template>

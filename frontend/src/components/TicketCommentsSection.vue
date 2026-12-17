<script setup>
import { computed, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'
import { sanitizeMultiLine, validateTextLength } from '@/utils/validation'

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

function isOwnComment(comment) {
  return Number(comment.user_id) === Number(auth.user?.id)
}

function initials(name) {
  const parts = String(name || 'U').trim().split(/\s+/).filter(Boolean)
  if (parts.length >= 2) return `${parts[0][0]}${parts[1][0]}`.toUpperCase()
  return String(name || 'U').slice(0, 2).toUpperCase()
}

async function submitComment() {
  errorMessage.value = ''
  const err = validateTextLength(message.value, {
    required: true,
    min: 1,
    max: 2000,
    multiline: true,
    label: 'Comment message',
  })
  if (err) {
    errorMessage.value = err
    return
  }

  submitting.value = true
  try {
    await ticketStore.createComment(props.ticketId, {
      message: sanitizeMultiLine(message.value),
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
  const err = validateTextLength(editingMessage.value, {
    required: true,
    min: 1,
    max: 2000,
    multiline: true,
    label: 'Comment message',
  })
  if (err) {
    toast.show(err, 'error')
    return
  }
  try {
    await ticketStore.updateComment(commentId, props.ticketId, {
      message: sanitizeMultiLine(editingMessage.value),
    })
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
      <h3 class="text-base font-semibold text-slate-900">
        Discussion &amp; Comments
        <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-600">
          {{ ticketStore.comments.length }}
        </span>
      </h3>
    </div>

    <div
      v-if="!ticketStore.comments.length"
      class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 p-6 text-center text-xs text-slate-500"
    >
      No replies yet. Start the conversation below.
    </div>

    <!-- Chat-Style Conversation Thread -->
    <ul v-else class="space-y-3">
      <li
        v-for="comment in ticketStore.comments"
        :key="comment.id"
        class="flex flex-col"
        :class="isOwnComment(comment) && !comment.is_internal ? 'items-end' : 'items-start'"
      >
        <div
          class="w-full max-w-[92%] rounded-xl border p-4 shadow-xs sm:max-w-[85%]"
          :class="
            comment.is_internal
              ? 'border-yellow-200 bg-yellow-50'
              : isOwnComment(comment)
                ? 'border-blue-200 bg-blue-50/60'
                : 'border-slate-200 bg-white'
          "
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <div
                class="flex h-6 w-6 items-center justify-center rounded-full font-mono text-[10px] font-bold"
                :class="
                  comment.is_internal
                    ? 'bg-amber-200 text-amber-900'
                    : isOwnComment(comment)
                      ? 'bg-blue-600 text-white'
                      : 'bg-slate-200 text-slate-700'
                "
              >
                {{ initials(comment.user?.name) }}
              </div>
              <span class="text-xs font-semibold text-slate-900">
                {{ comment.user?.name || 'User' }}
              </span>
              <span
                class="rounded-full bg-white/80 px-2 py-0.5 font-mono text-[10px] uppercase text-slate-600 ring-1 ring-slate-200"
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
                  class="text-[11px] font-medium text-slate-500 hover:text-blue-600"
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
              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
            />
            <div class="flex justify-end gap-2">
              <button
                type="button"
                class="rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-700"
                @click="editingCommentId = null"
              >
                Cancel
              </button>
              <button
                type="button"
                class="rounded-lg bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                @click="saveEdit(comment.id)"
              >
                Save
              </button>
            </div>
          </div>

          <p v-else class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">
            {{ comment.message }}
          </p>
        </div>
      </li>
    </ul>

    <!-- Reply Form -->
    <div
      v-if="isClosed"
      class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600"
    >
      This ticket is <strong class="uppercase">closed</strong>. New replies are disabled.
    </div>

    <form
      v-else
      class="space-y-3 rounded-xl border p-4 transition"
      :class="
        allowInternalToggle && isInternal
          ? 'border-yellow-300 bg-yellow-50'
          : 'border-slate-200 bg-slate-50/70'
      "
      @submit.prevent="submitComment"
    >
      <div v-if="allowInternalToggle" class="flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex rounded-lg bg-white p-0.5 ring-1 ring-slate-200">
          <button
            type="button"
            class="rounded-md px-3 py-1 text-xs font-semibold transition"
            :class="!isInternal ? 'bg-blue-600 text-white' : 'text-slate-600 hover:text-slate-900'"
            @click="isInternal = false"
          >
            Public Reply
          </button>
          <button
            type="button"
            class="rounded-md px-3 py-1 text-xs font-semibold transition"
            :class="isInternal ? 'bg-amber-500 text-white' : 'text-slate-600 hover:text-slate-900'"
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
        class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
      />

      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="submitting"
          class="rounded-lg px-4 py-2 text-xs font-semibold text-white shadow-sm transition disabled:opacity-50"
          :class="
            allowInternalToggle && isInternal
              ? 'bg-amber-600 hover:bg-amber-700'
              : 'bg-blue-600 hover:bg-blue-700'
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

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import PaymentStatusBadge from '@/components/PaymentStatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import QuotationStatusBadge from '@/components/QuotationStatusBadge.vue'
import ReopenTicketModal from '@/components/ReopenTicketModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import TicketAttachmentsSection from '@/components/TicketAttachmentsSection.vue'
import TicketCommentsSection from '@/components/TicketCommentsSection.vue'
import { useNotificationStore } from '@/stores/notificationStore'
import { useQuotationPaymentStore } from '@/stores/quotationsPayments'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const ticketStore = useTicketStore()
const qpStore = useQuotationPaymentStore()
const notificationStore = useNotificationStore()
const toast = useToastStore()

const ticketId = computed(() => Number(route.params.id))
const loading = ref(true)
const errorMessage = ref('')
const editing = ref(false)
const savingEdit = ref(false)

// Appointment action modal
const actionAppt = ref(null)
const actionStatus = ref('')
const actionNotes = ref('')
const updatingAppt = ref(false)

// Quotation response
const respondingQuotation = ref(false)

// Payment submission
const submittingPayment = ref(false)
const paymentError = ref('')
const isDragging = ref(false)
const proofFile = ref(null)
const paymentForm = reactive({
  payment_method: 'telebirr',
  transaction_reference: '',
})

const closingTicket = ref(false)
const reopenModalOpen = ref(false)
const reopening = ref(false)
const reopenError = ref('')

const editForm = reactive({
  title: '',
  category_id: '',
  priority: 'medium',
  contact_phone: '',
  preferred_support_method: 'no_preference',
  description: '',
})

const ticket = computed(() => ticketStore.currentTicket)
const visibleQuotation = computed(() => qpStore.ticketQuotations[0] || null)
const approvedQuotation = computed(
  () => qpStore.ticketQuotations.find((q) => q.status === 'approved') || null
)
const latestPayment = computed(() => qpStore.ticketPayments[0] || null)
const latestTransaction = computed(() => latestPayment.value?.transactions?.[0] || null)

async function loadDetails() {
  loading.value = true
  errorMessage.value = ''
  try {
    await ticketStore.fetchActiveCategories()
    const t = await ticketStore.fetchTicket(ticketId.value)
    Object.assign(editForm, {
      title: t.title,
      category_id: t.category_id,
      priority: t.priority,
      contact_phone: t.contact_phone,
      preferred_support_method: t.preferred_support_method || 'no_preference',
      description: t.description,
    })
    await Promise.all([
      ticketStore.fetchAppointments(ticketId.value),
      ticketStore.fetchComments(ticketId.value),
      ticketStore.fetchAttachments(ticketId.value),
      qpStore.fetchTicketQuotations(ticketId.value),
      qpStore.fetchTicketPayments(ticketId.value),
    ])
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Unable to load ticket details.'
  } finally {
    loading.value = false
  }
}

watch(ticketId, loadDetails)
onMounted(loadDetails)

import {
  collectFieldErrors,
  sanitizeMultiLine,
  sanitizeSingleLine,
  validateTextLength,
  validateTransactionReference,
  validateUploadFile,
} from '@/utils/validation'

async function saveEdit() {
  const validation = collectFieldErrors({
    title: validateTextLength(editForm.title, { required: true, min: 5, max: 200, label: 'Title' }),
    description: validateTextLength(editForm.description, {
      required: true,
      min: 15,
      max: 5000,
      multiline: true,
      label: 'Description',
    }),
  })
  if (!validation.valid) {
    toast.show(validation.firstError, 'error')
    return
  }

  savingEdit.value = true
  try {
    await ticketStore.updateTicket(ticketId.value, {
      ...editForm,
      title: sanitizeSingleLine(editForm.title),
      description: sanitizeMultiLine(editForm.description),
      category_id: Number(editForm.category_id),
    })
    editing.value = false
    toast.show('Ticket updated successfully.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Failed to update ticket.', 'error')
  } finally {
    savingEdit.value = false
  }
}

async function respondToQuotation(action) {
  if (!visibleQuotation.value) return
  respondingQuotation.value = true
  try {
    await qpStore.customerRespondQuotation(visibleQuotation.value.id, ticketId.value, { action })
    await ticketStore.fetchTicket(ticketId.value)
    toast.show(
      action === 'approve'
        ? 'Quotation approved. Please submit payment below.'
        : 'Quotation rejected.'
    )
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to respond to quotation.', 'error')
  } finally {
    respondingQuotation.value = false
  }
}

function handleFileSelect(event) {
  const file = event.target.files?.[0]
  if (file) {
    proofFile.value = file
  }
}

function handleFileDrop(event) {
  isDragging.value = false
  const file = event.dataTransfer?.files?.[0]
  if (file) {
    proofFile.value = file
  }
}

async function submitPaymentProof() {
  paymentError.value = ''

  const refErr = validateTransactionReference(paymentForm.transaction_reference, paymentForm.payment_method)
  if (refErr) {
    paymentError.value = refErr
    return
  }

  const requiresProof = ['bank_transfer', 'telebirr'].includes(paymentForm.payment_method)
  const fileErr = validateUploadFile(proofFile.value, {
    required: requiresProof,
    allowedExtensions: ['jpg', 'jpeg', 'png', 'pdf'],
    label: 'Proof file',
  })
  if (fileErr) {
    paymentError.value = fileErr
    return
  }

  submittingPayment.value = true

  try {
    const fd = new FormData()
    fd.append('payment_method', paymentForm.payment_method)
    const cleanedRef = sanitizeSingleLine(paymentForm.transaction_reference)
    if (cleanedRef) {
      fd.append('transaction_reference', cleanedRef)
    }
    if (proofFile.value) {
      fd.append('proof_file', proofFile.value)
    }

    await qpStore.submitPayment(ticketId.value, fd)
    await ticketStore.fetchTicket(ticketId.value)
    paymentForm.transaction_reference = ''
    proofFile.value = null
    toast.show('Payment proof submitted for admin verification.')
  } catch (err) {
    const errors = err.response?.data?.errors
    const firstFieldError = errors ? Object.values(errors).flat()[0] : null
    paymentError.value =
      firstFieldError || err.response?.data?.message || 'Unable to submit payment proof.'
  } finally {
    submittingPayment.value = false
  }
}

function printReceipt() {
  window.print()
}

async function confirmCloseTicket() {
  closingTicket.value = true
  try {
    await ticketStore.closeTicket(ticketId.value)
    toast.show('Ticket confirmed and closed.')
    notificationStore.fetchNotifications()
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to close ticket.', 'error')
  } finally {
    closingTicket.value = false
  }
}

async function submitReopen(note) {
  reopening.value = true
  reopenError.value = ''
  try {
    await ticketStore.reopenTicket(ticketId.value, { note })
    reopenModalOpen.value = false
    toast.show('Ticket reopened and sent back to your agent.')
    notificationStore.fetchNotifications()
  } catch (err) {
    reopenError.value = err.response?.data?.message || 'Unable to reopen ticket.'
  } finally {
    reopening.value = false
  }
}

async function confirmAppointment(appt) {
  updatingAppt.value = true
  try {
    await ticketStore.updateAppointmentStatus(appt.id, ticketId.value, {
      status: 'confirmed',
    })
    toast.show('Appointment confirmed.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to confirm appointment.', 'error')
  } finally {
    updatingAppt.value = false
  }
}

function openNoteAction(appt, status) {
  actionAppt.value = appt
  actionStatus.value = status
  actionNotes.value = ''
}

async function submitNoteAction() {
  if (!actionAppt.value) return
  updatingAppt.value = true
  try {
    await ticketStore.updateAppointmentStatus(actionAppt.value.id, ticketId.value, {
      status: actionStatus.value,
      notes: actionNotes.value || null,
    })
    toast.show(
      actionStatus.value === 'rescheduled'
        ? 'Reschedule request sent to your agent.'
        : 'Appointment cancelled.'
    )
    actionAppt.value = null
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to update appointment.', 'error')
  } finally {
    updatingAppt.value = false
  }
}

function formatMoney(amount) {
  return `${Number(amount || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} ETB`
}

function formatDateTime(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString()
}
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <RouterLink
          to="/requester/tickets"
          class="text-xs font-semibold text-slate-600 hover:text-[#2563EB]"
        >
          ← Back to My Tickets
        </RouterLink>

        <div class="flex items-center gap-2">
          <button
            v-if="ticket && ticket.status === 'open' && !editing"
            type="button"
            class="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            @click="editing = true"
          >
            Edit Open Ticket
          </button>
        </div>
      </div>

      <LoadingSkeleton v-if="loading" variant="cards" :rows="4" />

      <div
        v-else-if="errorMessage"
        class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700"
      >
        {{ errorMessage }}
      </div>

      <div v-else-if="ticket" class="grid gap-6 lg:grid-cols-12">
        <!-- 65% Left Main Column -->
        <div class="space-y-6 lg:col-span-8">
          <!-- Resolution Confirmation Banner -->
          <div
            v-if="ticket.status === 'resolved'"
            class="rounded-xl border border-emerald-200 border-l-4 border-l-emerald-600 bg-emerald-50/80 p-6 shadow-sm"
          >
            <div class="flex flex-wrap items-start justify-between gap-4">
              <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-emerald-700">
                  Resolution Proposed
                </p>
                <h2 class="mt-0.5 text-base font-bold text-emerald-950">
                  Your support specialist marked this ticket as resolved
                </h2>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  :disabled="closingTicket"
                  class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-50"
                  @click="confirmCloseTicket"
                >
                  {{ closingTicket ? 'Closing...' : 'Confirm & Close Ticket' }}
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                  @click="reopenError = ''; reopenModalOpen = true"
                >
                  Reopen Ticket
                </button>
              </div>
            </div>

            <div class="mt-4 grid gap-3 rounded-lg border border-emerald-200 bg-white p-4 text-xs sm:grid-cols-2">
              <div>
                <p class="font-semibold uppercase tracking-wider text-slate-500">Root Cause</p>
                <p class="mt-1 whitespace-pre-line text-slate-800">
                  {{ ticket.root_cause || '—' }}
                </p>
              </div>
              <div>
                <p class="font-semibold uppercase tracking-wider text-slate-500">Resolution Notes</p>
                <p class="mt-1 whitespace-pre-line text-slate-800">
                  {{ ticket.resolution_notes || '—' }}
                </p>
              </div>
            </div>
          </div>

          <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs font-bold text-[#2563EB]">
                {{ ticket.ticket_number }}
              </span>
              <StatusBadge :status="ticket.status" />
              <PriorityBadge :priority="ticket.priority" />
              <PaymentStatusBadge :status="ticket.payment_status" />
              <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-[#2563EB]">
                {{ ticket.category?.name }}
              </span>
            </div>

            <form v-if="editing" class="mt-4 space-y-4" @submit.prevent="saveEdit">
              <div>
                <label class="block text-xs font-medium text-slate-700">Title</label>
                <input
                  v-model="editForm.title"
                  type="text"
                  required
                  class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
                />
              </div>
              <div class="grid gap-3 sm:grid-cols-2">
                <div>
                  <label class="block text-xs font-medium text-slate-700">Category</label>
                  <select
                    v-model="editForm.category_id"
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
                  >
                    <option v-for="cat in ticketStore.categories" :key="cat.id" :value="cat.id">
                      {{ cat.name }}
                    </option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-medium text-slate-700">Priority</label>
                  <select
                    v-model="editForm.priority"
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
                  >
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700">Description</label>
                <textarea
                  v-model="editForm.description"
                  rows="4"
                  required
                  class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
                />
              </div>
              <div class="flex justify-end gap-2">
                <button
                  type="button"
                  class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700"
                  @click="editing = false"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  :disabled="savingEdit"
                  class="rounded-lg bg-[#2563EB] px-4 py-1.5 text-xs font-semibold text-white"
                >
                  {{ savingEdit ? 'Saving...' : 'Save Changes' }}
                </button>
              </div>
            </form>

            <template v-else>
              <h2 class="mt-3 text-xl font-bold text-slate-900">{{ ticket.title }}</h2>
              <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                {{ ticket.description }}
              </p>
            </template>
          </div>

          <!-- Quotation Card (Admin-approved & visible quotations only) -->
          <div
            v-if="visibleQuotation"
            class="rounded-xl border border-[#E2E8F0] bg-white p-6"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 class="text-sm font-bold text-slate-900">Service Quotation</h3>
                <p class="font-mono text-xs text-slate-500">
                  Valid Until: {{ visibleQuotation.valid_until || '—' }}
                </p>
              </div>
              <QuotationStatusBadge :status="visibleQuotation.status" />
            </div>

            <div class="mt-4 overflow-x-auto rounded-lg border border-[#E2E8F0]">
              <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                <thead class="bg-slate-50 text-slate-500">
                  <tr>
                    <th class="px-3.5 py-2 text-left font-medium">Description</th>
                    <th class="px-3.5 py-2 text-right font-medium">Qty</th>
                    <th class="px-3.5 py-2 text-right font-medium">Unit Price</th>
                    <th class="px-3.5 py-2 text-right font-medium">Total</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                  <tr v-for="item in visibleQuotation.items" :key="item.id">
                    <td class="px-3.5 py-2.5 font-medium text-slate-900">{{ item.description }}</td>
                    <td class="px-3.5 py-2.5 text-right font-mono">{{ item.quantity }}</td>
                    <td class="px-3.5 py-2.5 text-right font-mono">
                      {{ formatMoney(item.unit_price) }}
                    </td>
                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold text-slate-900">
                      {{ formatMoney(item.total_price) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="mt-4 flex flex-col items-end gap-1 text-xs">
              <p class="text-slate-600">
                Subtotal:
                <span class="font-mono font-semibold text-slate-900">
                  {{ formatMoney(visibleQuotation.subtotal) }}
                </span>
              </p>
              <p class="text-slate-600">
                Discount:
                <span class="font-mono font-semibold text-slate-900">
                  -{{ formatMoney(visibleQuotation.discount) }}
                </span>
              </p>
              <p class="text-sm font-bold text-slate-900">
                Grand Total:
                <span class="font-mono text-[#2563EB]">
                  {{ formatMoney(visibleQuotation.total_amount) }}
                </span>
              </p>
            </div>

            <div
              v-if="visibleQuotation.status === 'pending_customer'"
              class="mt-5 flex flex-wrap justify-end gap-2.5 border-t border-[#E2E8F0] pt-4"
            >
              <button
                type="button"
                :disabled="respondingQuotation"
                class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                @click="respondToQuotation('reject')"
              >
                Reject
              </button>
              <button
                type="button"
                :disabled="respondingQuotation"
                class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                @click="respondToQuotation('approve')"
              >
                Approve Quotation
              </button>
            </div>
          </div>

          <!-- Payment Submission Card -->
          <div
            v-if="
              approvedQuotation &&
              (!latestPayment || ['unpaid', 'rejected'].includes(latestPayment.payment_status))
            "
            class="rounded-xl border border-[#E2E8F0] bg-white p-6"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-slate-900">Submit Upfront Payment</h3>
              <span class="font-mono text-sm font-bold text-[#2563EB]">
                Due: {{ formatMoney(latestPayment?.total_amount ?? approvedQuotation.total_amount) }}
              </span>
            </div>

            <div
              v-if="latestPayment?.payment_status === 'rejected'"
              class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3.5 text-xs text-red-800"
            >
              <p class="font-semibold">Previous payment proof was rejected.</p>
              <p v-if="latestTransaction?.notes" class="mt-1">
                Reason: {{ latestTransaction.notes }}
              </p>
              <p class="mt-1">Please submit a valid transaction reference and proof file below.</p>
            </div>

            <div
              v-if="paymentError"
              class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"
            >
              {{ paymentError }}
            </div>

            <form class="mt-4 space-y-4" @submit.prevent="submitPaymentProof">
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="block text-xs font-medium text-slate-700">Payment Method *</label>
                  <select
                    v-model="paymentForm.payment_method"
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
                  >
                    <option value="telebirr">Telebirr</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cash">Cash</option>
                    <option value="online">Online</option>
                  </select>
                </div>

                <div>
                  <label class="block text-xs font-medium text-slate-700">
                    Transaction Reference
                    {{ paymentForm.payment_method === 'cash' ? '(Optional for Cash)' : '*' }}
                  </label>
                  <input
                    v-model="paymentForm.transaction_reference"
                    type="text"
                    :required="paymentForm.payment_method !== 'cash'"
                    placeholder="e.g., TB-2026-884422"
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 font-mono text-sm"
                  />
                </div>
              </div>

              <div>
                <label class="block text-xs font-medium text-slate-700">
                  Proof of Payment (JPG, PNG, PDF — max 5MB)
                  {{
                    ['bank_transfer', 'telebirr'].includes(paymentForm.payment_method)
                      ? '*'
                      : '(Optional)'
                  }}
                </label>

                <label
                  class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-5 text-center transition"
                  :class="
                    isDragging
                      ? 'border-[#2563EB] bg-blue-50'
                      : 'border-[#E2E8F0] bg-slate-50 hover:bg-slate-100/70'
                  "
                  @dragover.prevent="isDragging = true"
                  @dragleave.prevent="isDragging = false"
                  @drop.prevent="handleFileDrop"
                >
                  <input
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                    class="sr-only"
                    @change="handleFileSelect"
                  />
                  <p class="text-xs font-semibold text-slate-700">
                    {{
                      proofFile
                        ? `Selected: ${proofFile.name}`
                        : 'Drag & drop receipt here, or click to browse'
                    }}
                  </p>
                  <p class="mt-1 text-[11px] text-slate-500">JPG, PNG, or PDF up to 5MB</p>
                </label>
              </div>

              <div class="flex justify-end">
                <button
                  type="submit"
                  :disabled="submittingPayment"
                  class="rounded-lg bg-[#2563EB] px-5 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                >
                  {{ submittingPayment ? 'Submitting...' : 'Submit Payment Proof' }}
                </button>
              </div>
            </form>
          </div>

          <!-- Pending Verification Banner -->
          <div
            v-else-if="latestPayment?.payment_status === 'pending_verification'"
            class="rounded-xl border border-amber-200 bg-amber-50 p-5"
          >
            <div class="flex items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-amber-900">
                Payment Proof Submitted — Awaiting Admin Verification
              </h3>
              <PaymentStatusBadge status="pending_verification" />
            </div>
            <p class="mt-1.5 text-xs text-amber-800">
              Method: <strong class="uppercase">{{ latestPayment.payment_method }}</strong> · Ref:
              <span class="font-mono">{{ latestPayment.transaction_reference || 'N/A' }}</span> ·
              Amount: <span class="font-mono font-semibold">{{ formatMoney(latestPayment.total_amount) }}</span>
            </p>
          </div>

          <!-- Paid Receipt Card -->
          <div
            v-else-if="latestPayment?.payment_status === 'paid'"
            class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-6"
          >
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <p class="font-mono text-xs font-bold uppercase text-emerald-700">
                  Official Receipt
                </p>
                <h3 class="mt-0.5 text-base font-bold text-emerald-950">
                  Payment Confirmed &amp; Verified
                </h3>
              </div>
              <button
                type="button"
                class="rounded-lg border border-emerald-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50"
                @click="printReceipt"
              >
                Print Receipt
              </button>
            </div>

            <div class="mt-4 grid gap-3 rounded-lg border border-emerald-200 bg-white p-4 text-xs sm:grid-cols-2">
              <div>
                <p class="text-slate-500">Total Paid</p>
                <p class="font-mono text-sm font-bold text-slate-900">
                  {{ formatMoney(latestPayment.total_amount) }}
                </p>
              </div>
              <div>
                <p class="text-slate-500">Payment Method</p>
                <p class="font-semibold capitalize text-slate-900">
                  {{ String(latestPayment.payment_method || '').replace('_', ' ') }}
                </p>
              </div>
              <div>
                <p class="text-slate-500">Transaction Reference</p>
                <p class="font-mono font-medium text-slate-900">
                  {{ latestPayment.transaction_reference || 'Cash Payment' }}
                </p>
              </div>
              <div>
                <p class="text-slate-500">Paid Date</p>
                <p class="font-mono text-slate-900">{{ formatDateTime(latestPayment.paid_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Attachments Card -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <TicketAttachmentsSection
              :ticket-id="ticket.id"
              :ticket-status="ticket.status"
            />
          </div>

          <!-- Public Comments Thread -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <TicketCommentsSection
              :ticket-id="ticket.id"
              :ticket-status="ticket.status"
              :allow-internal-toggle="false"
            />
          </div>
        </div>

        <!-- 35% Right Meta Sidebar -->
        <aside class="space-y-5 lg:col-span-4">
          <!-- Ticket Info & Assigned Agent Card -->
          <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 text-xs shadow-sm">
            <h3 class="font-bold uppercase tracking-wider text-slate-500">Ticket Information</h3>

            <div>
              <p class="text-[11px] font-medium uppercase text-slate-400">Assigned Specialist</p>
              <p class="mt-1 text-sm font-semibold text-slate-900">
                {{ ticket.agent?.name || 'Awaiting Assignment' }}
              </p>
              <p v-if="ticket.agent?.agent_profile" class="mt-0.5 text-slate-600">
                {{ ticket.agent.agent_profile.specialization_title }}
              </p>
              <a
                v-if="ticket.agent?.phone"
                :href="`tel:${ticket.agent.phone}`"
                class="mt-1.5 inline-flex items-center gap-1.5 font-mono text-xs font-semibold text-blue-600 hover:underline"
              >
                Call Specialist: {{ ticket.agent.phone }}
              </a>
            </div>

            <div class="border-t border-slate-100 pt-3">
              <p class="text-[11px] font-medium uppercase text-slate-400">Category</p>
              <p class="mt-1 font-semibold text-slate-800">{{ ticket.category?.name || '—' }}</p>
            </div>

            <div class="border-t border-slate-100 pt-3">
              <p class="text-[11px] font-medium uppercase text-slate-400">Support Method</p>
              <p class="mt-1 text-sm font-semibold capitalize text-slate-900">
                {{ ticket.support_method || 'Diagnosis Pending' }}
              </p>
              <p v-if="ticket.support_method_reason" class="mt-1 leading-relaxed text-slate-600">
                {{ ticket.support_method_reason }}
              </p>
            </div>
          </div>

          <!-- Physical Visit Appointments Card -->
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
              Physical Visit Appointments
            </h3>

            <div
              v-if="!ticketStore.appointments.length"
              class="mt-3 rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500"
            >
              No physical visit appointments scheduled.
            </div>

            <ul v-else class="mt-3 space-y-3">
              <li
                v-for="appt in ticketStore.appointments"
                :key="appt.id"
                class="rounded-xl border border-slate-200 bg-slate-50/50 p-3.5"
              >
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="font-mono text-xs font-bold text-slate-900">
                    {{ appt.appointment_date }} · {{ String(appt.start_time).slice(0, 5) }}
                    <template v-if="appt.end_time">
                      – {{ String(appt.end_time).slice(0, 5) }}
                    </template>
                  </span>
                  <AppointmentStatusBadge :status="appt.status" />
                </div>
                <p v-if="appt.service_location" class="mt-1.5 text-xs text-slate-700">
                  {{ appt.service_location.city }}, {{ appt.service_location.sub_city }} —
                  {{ appt.service_location.address }}
                </p>
                <p v-if="appt.notes" class="mt-1 text-xs text-slate-500">{{ appt.notes }}</p>

                <div
                  v-if="!['completed', 'cancelled'].includes(appt.status)"
                  class="mt-3 flex flex-wrap gap-1.5 border-t border-slate-200 pt-2.5"
                >
                  <button
                    v-if="appt.status !== 'confirmed'"
                    type="button"
                    :disabled="updatingAppt"
                    class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                    @click="confirmAppointment(appt)"
                  >
                    Confirm
                  </button>
                  <button
                    type="button"
                    :disabled="updatingAppt"
                    class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100"
                    @click="openNoteAction(appt, 'rescheduled')"
                  >
                    Reschedule
                  </button>
                  <button
                    type="button"
                    :disabled="updatingAppt"
                    class="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
                    @click="openNoteAction(appt, 'cancelled')"
                  >
                    Cancel
                  </button>
                </div>
              </li>
            </ul>
          </div>

          <!-- Status History Timeline -->
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
              Status History
            </h3>
            <ul class="mt-4 space-y-3 border-l-2 border-slate-200 pl-4">
              <li
                v-for="item in ticket.histories"
                :key="item.id"
                class="relative text-xs"
              >
                <span
                  class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-blue-600"
                />
                <p class="font-semibold uppercase text-slate-900">
                  {{ item.old_status ? `${item.old_status} → ` : '' }}{{ item.new_status }}
                </p>
                <p v-if="item.note" class="mt-0.5 text-slate-600">{{ item.note }}</p>
                <p class="mt-0.5 font-mono text-[10px] text-slate-400">
                  {{ formatDateTime(item.created_at) }}
                </p>
              </li>
            </ul>
          </div>
        </aside>
      </div>
    </div>

    <!-- Reschedule / Cancel Note Modal -->
    <div v-if="actionAppt" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="actionAppt = null" />
      <div class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900">
          {{ actionStatus === 'rescheduled' ? 'Request Appointment Reschedule' : 'Cancel Appointment' }}
        </h3>
        <form class="mt-4 space-y-4" @submit.prevent="submitNoteAction">
          <div>
            <label class="block text-xs font-medium text-slate-700">Reason / Preferred Time</label>
            <textarea
              v-model="actionNotes"
              rows="3"
              placeholder="Share preferred time window or cancellation reason..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>
          <div class="flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="actionAppt = null"
            >
              Close
            </button>
            <button
              type="submit"
              :disabled="updatingAppt"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
            >
              Submit
            </button>
          </div>
        </form>
      </div>
    </div>

    <ReopenTicketModal
      :open="reopenModalOpen"
      :submitting="reopening"
      :error-message="reopenError"
      @close="reopenModalOpen = false"
      @submit="submitReopen"
    />
  </AppShell>
</template>

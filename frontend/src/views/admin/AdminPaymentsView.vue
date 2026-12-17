<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import Pagination from '@/components/Pagination.vue'
import PaymentStatusBadge from '@/components/PaymentStatusBadge.vue'
import { useQuotationPaymentStore } from '@/stores/quotationsPayments'
import { useToastStore } from '@/stores/toast'
import { sanitizeMultiLine, validateTextLength } from '@/utils/validation'

const qpStore = useQuotationPaymentStore()
const toast = useToastStore()

const activeStatus = ref('pending_verification')
const page = ref(1)
const processingId = ref(null)

// View proof modal
const proofModalOpen = ref(false)
const proofLoading = ref(false)
const proofError = ref('')
const proofUrl = ref('')
const proofType = ref('')
const proofTx = ref(null)

// Reject modal
const rejectPaymentTarget = ref(null)
const rejectionReason = ref('')
const rejectError = ref('')

const tabs = [
  { key: 'pending_verification', label: 'Pending Verification' },
  { key: 'paid', label: 'Paid' },
  { key: 'rejected', label: 'Rejected' },
]

async function loadPayments(p = 1) {
  page.value = p
  await qpStore.fetchAdminPayments({ payment_status: activeStatus.value, page: p })
}

function selectTab(statusKey) {
  activeStatus.value = statusKey
  loadPayments(1)
}

function latestTransaction(payment) {
  return payment.transactions?.[0] || null
}

function revokeProofUrl() {
  if (proofUrl.value) {
    URL.revokeObjectURL(proofUrl.value)
    proofUrl.value = ''
  }
}

async function openProofModal(payment) {
  const tx = latestTransaction(payment)
  if (!tx || !tx.has_proof_file) return

  revokeProofUrl()
  proofTx.value = tx
  proofModalOpen.value = true
  proofLoading.value = true
  proofError.value = ''
  proofType.value = ''

  try {
    const { blob, contentType } = await qpStore.fetchProofBlob(tx.id)
    proofType.value = contentType
    proofUrl.value = URL.createObjectURL(blob)
  } catch (err) {
    proofError.value = err.response?.data?.message || 'Unable to load payment proof file.'
  } finally {
    proofLoading.value = false
  }
}

function closeProofModal() {
  proofModalOpen.value = false
  revokeProofUrl()
}

async function verifyPayment(payment) {
  processingId.value = payment.id
  try {
    await qpStore.verifyPayment(payment.id, { action: 'verify' })
    toast.show(`${payment.ticket?.ticket_number || 'Payment'} verified and marked as Paid.`)
    await loadPayments(page.value)
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to verify payment.', 'error')
  } finally {
    processingId.value = null
  }
}

function openRejectModal(payment) {
  rejectPaymentTarget.value = payment
  rejectionReason.value = ''
  rejectError.value = ''
}

async function submitRejection() {
  if (!rejectPaymentTarget.value) return
  const reasonError = validateTextLength(rejectionReason.value, {
    required: true,
    min: 5,
    max: 1000,
    multiline: true,
    label: 'Rejection reason',
  })
  if (reasonError) {
    rejectError.value = reasonError
    return
  }

  processingId.value = rejectPaymentTarget.value.id
  rejectError.value = ''
  try {
    await qpStore.verifyPayment(rejectPaymentTarget.value.id, {
      action: 'reject',
      rejection_reason: sanitizeMultiLine(rejectionReason.value),
    })
    toast.show('Payment proof rejected.')
    rejectPaymentTarget.value = null
    await loadPayments(page.value)
  } catch (err) {
    rejectError.value = err.response?.data?.message || 'Unable to reject payment.'
  } finally {
    processingId.value = null
  }
}

function methodBadgeLabel(method) {
  const map = {
    telebirr: 'Telebirr',
    bank_transfer: 'Bank Transfer',
    cash: 'Cash',
    online: 'Online',
  }
  return map[method] || method || '—'
}

function formatMoney(amount) {
  return `${Number(amount || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} ETB`
}

function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString()
}

onBeforeUnmount(revokeProofUrl)
onMounted(() => loadPayments(1))
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Payment Verification</h2>
        <p class="mt-0.5 text-sm text-slate-600">
          Inspect submitted transaction references and proofs before unlocking external ticket
          work.
        </p>
      </div>

      <div class="flex flex-wrap gap-2">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          class="rounded-lg border px-3.5 py-2 text-xs font-semibold transition"
          :class="
            activeStatus === tab.key
              ? 'border-blue-600 bg-blue-600 text-white shadow-sm'
              : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
          "
          @click="selectTab(tab.key)"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <LoadingSkeleton v-if="qpStore.loading" variant="table" :rows="5" />

        <EmptyState
          v-else-if="!qpStore.adminPayments.length"
          title="No payment submissions in this queue"
          description="External customer payments submitted for verification will appear here."
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Ticket #</th>
                <th class="px-5 py-3.5">Customer</th>
                <th class="px-5 py-3.5">Amount</th>
                <th class="px-5 py-3.5">Method</th>
                <th class="px-5 py-3.5">Reference</th>
                <th class="px-5 py-3.5">Submitted</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr v-for="p in qpStore.adminPayments" :key="p.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4 font-mono text-xs font-semibold text-[#2563EB]">
                  {{ p.ticket?.ticket_number }}
                </td>
                <td class="px-5 py-4">
                  <p class="font-medium text-slate-900">{{ p.ticket?.requester?.name }}</p>
                  <p class="text-xs text-slate-500">{{ p.ticket?.requester?.phone }}</p>
                </td>
                <td class="px-5 py-4 font-mono text-xs font-bold text-slate-900">
                  {{ formatMoney(p.total_amount) }}
                </td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                  >
                    {{ methodBadgeLabel(p.payment_method) }}
                  </span>
                </td>
                <td class="px-5 py-4 font-mono text-xs text-slate-700">
                  {{ p.transaction_reference || '—' }}
                </td>
                <td class="px-5 py-4 font-mono text-xs text-slate-500">
                  {{ formatDate(latestTransaction(p)?.transaction_date || p.updated_at) }}
                </td>
                <td class="px-5 py-4">
                  <PaymentStatusBadge :status="p.payment_status" />
                </td>
                <td class="px-5 py-4 text-right">
                  <div class="flex flex-wrap justify-end gap-1.5">
                    <button
                      v-if="latestTransaction(p)?.has_proof_file"
                      type="button"
                      class="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      @click="openProofModal(p)"
                    >
                      View Proof
                    </button>

                    <template v-if="p.payment_status === 'pending_verification'">
                      <button
                        type="button"
                        :disabled="processingId === p.id"
                        class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                        @click="verifyPayment(p)"
                      >
                        Verify &amp; Mark Paid
                      </button>
                      <button
                        type="button"
                        :disabled="processingId === p.id"
                        class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                        @click="openRejectModal(p)"
                      >
                        Reject
                      </button>
                    </template>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="qpStore.adminPaymentsMeta" @page-change="loadPayments" />
      </div>
    </div>

    <!-- Authenticated Proof Viewer Modal -->
    <div v-if="proofModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/55" @click="closeProofModal" />
      <div
        class="relative z-10 max-h-[92vh] w-full max-w-3xl overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-2xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <div>
            <h3 class="text-base font-bold text-slate-900">Payment Proof Attachment</h3>
            <p class="font-mono text-xs text-slate-500">
              Ref: {{ proofTx?.transaction_reference || 'N/A' }}
            </p>
          </div>
          <div class="flex items-center gap-2">
            <a
              v-if="proofUrl"
              :href="proofUrl"
              :download="proofTx?.proof_file_name || 'payment-proof'"
              class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-semibold text-[#2563EB] hover:bg-blue-50"
            >
              Download
            </a>
            <button
              type="button"
              class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100"
              @click="closeProofModal"
            >
              ✕
            </button>
          </div>
        </div>

        <div class="max-h-[75vh] overflow-auto bg-slate-100 p-4">
          <div v-if="proofLoading" class="py-12 text-center text-sm text-slate-500">
            Loading proof securely...
          </div>
          <div
            v-else-if="proofError"
            class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {{ proofError }}
          </div>
          <img
            v-else-if="proofType.startsWith('image/')"
            :src="proofUrl"
            alt="Payment proof"
            class="mx-auto max-h-[68vh] rounded-lg border border-[#E2E8F0] bg-white object-contain"
          />
          <iframe
            v-else-if="proofType.includes('pdf')"
            :src="proofUrl"
            class="h-[68vh] w-full rounded-lg border border-[#E2E8F0] bg-white"
            title="Payment proof PDF"
          />
          <div v-else class="py-8 text-center text-sm text-slate-600">
            Preview not supported. Use the Download button above to open the file.
          </div>
        </div>
      </div>
    </div>

    <!-- Reject Payment Modal -->
    <div v-if="rejectPaymentTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="rejectPaymentTarget = null" />
      <div class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900">Reject Payment Proof</h3>
        <p class="mt-1 text-xs text-slate-500">
          Explain why this submission is invalid so the customer can re-submit proof.
        </p>

        <form class="mt-4 space-y-4" @submit.prevent="submitRejection">
          <div
            v-if="rejectError"
            class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
          >
            {{ rejectError }}
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Rejection Reason *</label>
            <textarea
              v-model="rejectionReason"
              rows="3"
              required
              placeholder="e.g., Transaction reference not found or screenshot cropped..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>

          <div class="flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="rejectPaymentTarget = null"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="processingId === rejectPaymentTarget.id"
              class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
            >
              Confirm Reject
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import Pagination from '@/components/Pagination.vue'
import QuotationStatusBadge from '@/components/QuotationStatusBadge.vue'
import { useQuotationPaymentStore } from '@/stores/quotationsPayments'
import { useToastStore } from '@/stores/toast'
import { sanitizeMultiLine, validateTextLength } from '@/utils/validation'

const qpStore = useQuotationPaymentStore()
const toast = useToastStore()

const activeStatus = ref('pending_admin')
const page = ref(1)

const reviewQuotation = ref(null)
const discountOverride = ref(0)
const adminNote = ref('')
const submitting = ref(false)
const actionError = ref('')

const tabs = [
  { key: 'pending_admin', label: 'Pending Approval' },
  { key: 'pending_customer', label: 'Sent to Customer' },
  { key: 'approved', label: 'Approved' },
  { key: 'rejected', label: 'Rejected' },
]

const previewGrandTotal = computed(() => {
  if (!reviewQuotation.value) return 0
  return Math.max(0, Number(reviewQuotation.value.subtotal) - Number(discountOverride.value || 0))
})

async function loadQuotations(p = 1) {
  page.value = p
  await qpStore.fetchAdminQuotations({ status: activeStatus.value, page: p })
}

function selectTab(statusKey) {
  activeStatus.value = statusKey
  loadQuotations(1)
}

function openReviewDrawer(q) {
  reviewQuotation.value = q
  discountOverride.value = Number(q.discount || 0)
  adminNote.value = q.admin_notes || ''
  actionError.value = ''
}

async function handleDecision(action) {
  if (!reviewQuotation.value) return
  actionError.value = ''

  const discountVal = Number(discountOverride.value || 0)
  const subtotal = Number(reviewQuotation.value.subtotal || 0)
  if (discountVal < 0 || discountVal > subtotal) {
    actionError.value = 'Discount must be between 0 and the quotation subtotal.'
    return
  }

  const noteErr = validateTextLength(adminNote.value, {
    required: false,
    max: 1000,
    multiline: true,
    label: 'Admin note',
  })
  if (noteErr) {
    actionError.value = noteErr
    return
  }

  submitting.value = true
  try {
    await qpStore.adminApproveQuotation(reviewQuotation.value.id, {
      action,
      discount: discountVal,
      note: sanitizeMultiLine(adminNote.value) || null,
    })
    toast.show(
      action === 'approve'
        ? 'Quotation approved and sent to customer.'
        : 'Quotation rejected and returned to agent.'
    )
    reviewQuotation.value = null
    await loadQuotations(page.value)
  } catch (err) {
    actionError.value = err.response?.data?.message || 'Unable to process quotation decision.'
  } finally {
    submitting.value = false
  }
}

function formatMoney(amount) {
  return `${Number(amount || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} ETB`
}

onMounted(() => loadQuotations(1))
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Quotation Approvals</h2>
        <p class="mt-0.5 text-sm text-slate-600">
          Review technician cost estimates, adjust discounts if needed, and approve before
          customers see them.
        </p>
      </div>

      <!-- Status Tabs -->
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
          v-else-if="!qpStore.adminQuotations.length"
          title="No quotations in this queue"
          description="Agent-submitted quotations matching the selected status will appear here."
        />

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Ticket #</th>
                <th class="px-5 py-3.5">Customer</th>
                <th class="px-5 py-3.5">Prepared By</th>
                <th class="px-5 py-3.5">Total Amount</th>
                <th class="px-5 py-3.5">Valid Until</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] bg-white">
              <tr v-for="q in qpStore.adminQuotations" :key="q.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4 font-mono text-xs font-semibold text-[#2563EB]">
                  {{ q.ticket?.ticket_number }}
                </td>
                <td class="px-5 py-4">
                  <p class="font-medium text-slate-900">{{ q.ticket?.requester?.name }}</p>
                  <p class="text-xs text-slate-500">{{ q.ticket?.title }}</p>
                </td>
                <td class="px-5 py-4 text-xs text-slate-700">{{ q.prepared_by_user?.name }}</td>
                <td class="px-5 py-4 font-mono text-xs font-bold text-slate-900">
                  {{ formatMoney(q.total_amount) }}
                </td>
                <td class="px-5 py-4 font-mono text-xs text-slate-600">
                  {{ q.valid_until || '—' }}
                </td>
                <td class="px-5 py-4">
                  <QuotationStatusBadge :status="q.status" />
                </td>
                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                    @click="openReviewDrawer(q)"
                  >
                    Review
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination :meta="qpStore.adminQuotationsMeta" @page-change="loadQuotations" />
      </div>
    </div>

    <!-- Review Slide-Over Drawer -->
    <div v-if="reviewQuotation" class="fixed inset-0 z-50 flex justify-end">
      <div class="fixed inset-0 bg-slate-900/45" @click="reviewQuotation = null" />
      <div
        class="relative z-10 flex h-full w-full max-w-xl flex-col overflow-y-auto border-l border-[#E2E8F0] bg-white shadow-2xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <div>
            <p class="font-mono text-xs font-semibold text-[#2563EB]">
              {{ reviewQuotation.ticket?.ticket_number }} · Quotation #{{ reviewQuotation.id }}
            </p>
            <h3 class="mt-0.5 text-base font-bold text-slate-900">
              {{ reviewQuotation.ticket?.title }}
            </h3>
          </div>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100"
            @click="reviewQuotation = null"
          >
            ✕
          </button>
        </div>

        <div class="flex-1 space-y-5 p-6">
          <div
            v-if="actionError"
            class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"
          >
            {{ actionError }}
          </div>

          <div class="flex items-center justify-between rounded-lg bg-slate-50 p-3.5 text-xs">
            <div>
              <p class="text-slate-500">Customer</p>
              <p class="font-semibold text-slate-900">{{ reviewQuotation.ticket?.requester?.name }}</p>
            </div>
            <div>
              <p class="text-slate-500">Prepared By</p>
              <p class="font-semibold text-slate-900">{{ reviewQuotation.prepared_by_user?.name }}</p>
            </div>
            <QuotationStatusBadge :status="reviewQuotation.status" />
          </div>

          <div>
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">
              Itemized Cost Breakdown
            </h4>
            <div class="mt-2 overflow-x-auto rounded-lg border border-[#E2E8F0]">
              <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                <thead class="bg-slate-50 text-slate-500">
                  <tr>
                    <th class="px-3 py-2 text-left font-medium">Type</th>
                    <th class="px-3 py-2 text-left font-medium">Description</th>
                    <th class="px-3 py-2 text-right font-medium">Qty</th>
                    <th class="px-3 py-2 text-right font-medium">Unit</th>
                    <th class="px-3 py-2 text-right font-medium">Total</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                  <tr v-for="item in reviewQuotation.items" :key="item.id">
                    <td class="px-3 py-2 capitalize text-slate-600">{{ item.item_type }}</td>
                    <td class="px-3 py-2 font-medium text-slate-900">{{ item.description }}</td>
                    <td class="px-3 py-2 text-right font-mono">{{ item.quantity }}</td>
                    <td class="px-3 py-2 text-right font-mono">
                      {{ formatMoney(item.unit_price) }}
                    </td>
                    <td class="px-3 py-2 text-right font-mono font-semibold text-slate-900">
                      {{ formatMoney(item.total_price) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="space-y-3 rounded-xl border border-[#E2E8F0] bg-slate-50 p-4 text-xs">
            <div class="flex justify-between">
              <span class="text-slate-600">Subtotal</span>
              <span class="font-mono font-semibold text-slate-900">
                {{ formatMoney(reviewQuotation.subtotal) }}
              </span>
            </div>

            <div class="flex items-center justify-between gap-4">
              <label class="text-slate-600">Discount Override (ETB)</label>
              <input
                v-model.number="discountOverride"
                :disabled="reviewQuotation.status !== 'pending_admin'"
                type="number"
                min="0"
                step="0.01"
                class="w-36 rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-right font-mono text-xs disabled:bg-slate-100"
              />
            </div>

            <div class="flex justify-between border-t border-[#E2E8F0] pt-2.5 text-sm font-bold">
              <span class="text-slate-900">Grand Total</span>
              <span class="font-mono text-[#2563EB]">{{ formatMoney(previewGrandTotal) }}</span>
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Admin Note (Optional)</label>
            <textarea
              v-model="adminNote"
              :disabled="reviewQuotation.status !== 'pending_admin'"
              rows="3"
              placeholder="Discount rationale or instructions if rejecting..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm disabled:bg-slate-50"
            />
          </div>
        </div>

        <div
          v-if="reviewQuotation.status === 'pending_admin'"
          class="flex flex-wrap justify-end gap-2.5 border-t border-[#E2E8F0] bg-slate-50 px-6 py-4"
        >
          <button
            type="button"
            :disabled="submitting"
            class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
            @click="handleDecision('reject')"
          >
            Reject &amp; Return to Agent
          </button>
          <button
            type="button"
            :disabled="submitting"
            class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
            @click="handleDecision('approve')"
          >
            Approve &amp; Send to Customer
          </button>
        </div>
      </div>
    </div>
  </AppShell>
</template>

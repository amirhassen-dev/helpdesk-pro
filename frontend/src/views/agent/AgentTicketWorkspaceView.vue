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
import {
  collectFieldErrors,
  normalizePhoneNumber,
  sanitizeMultiLine,
  sanitizeSingleLine,
  validatePhoneNumber,
  validateTextLength,
} from '@/utils/validation'

const route = useRoute()
const ticketStore = useTicketStore()
const qpStore = useQuotationPaymentStore()
const notificationStore = useNotificationStore()
const toast = useToastStore()

const ticketId = computed(() => Number(route.params.id))
const loading = ref(true)
const loadError = ref('')
const activeTab = ref('overview')

// Call log modal
const callModalOpen = ref(false)
const savingCall = ref(false)
const callError = ref('')
const callForm = reactive({
  phone_number: '',
  call_purpose: 'diagnosis',
  call_summary: '',
  called_at: '',
})

// Diagnosis form
const savingDiagnosis = ref(false)
const diagnosisError = ref('')
const diagnosisForm = reactive({
  support_method: 'remote',
  support_method_reason: '',
})

// Appointment scheduler & reschedule modal
const savingAppointment = ref(false)
const appointmentError = ref('')
const appointmentForm = reactive({
  service_location_id: '',
  appointment_date: '',
  start_time: '10:00',
  end_time: '11:30',
  notes: '',
})

const editingAppointment = ref(null)
const editApptForm = reactive({
  service_location_id: '',
  appointment_date: '',
  start_time: '',
  end_time: '',
  notes: '',
})

// Quotation builder
const showQuotationForm = ref(false)
const savingQuotation = ref(false)
const quotationError = ref('')
const defaultValidUntil = new Date(Date.now() + 7 * 86400000).toISOString().split('T')[0]
const quotationForm = reactive({
  discount: 0,
  valid_until: defaultValidUntil,
  items: [{ item_type: 'service', description: '', quantity: 1, unit_price: 0 }],
})

// Resolution box
const resolving = ref(false)
const resolveError = ref('')
const resolveForm = reactive({
  root_cause: '',
  resolution_notes: '',
})

// Work log form
const savingWorkLog = ref(false)
const workLogError = ref('')
const workLogForm = reactive({
  work_type: 'remote',
  time_spent_minutes: 30,
  work_description: '',
})

// Reopen modal
const reopenModalOpen = ref(false)
const reopening = ref(false)
const reopenError = ref('')

const formattedTotalTime = computed(() => {
  const total = Number(ticketStore.totalTimeSpentMinutes || 0)
  const hrs = Math.floor(total / 60)
  const mins = total % 60
  return hrs > 0 ? `${hrs}h ${mins}m` : `${mins}m`
})

const todayStr = new Date().toISOString().split('T')[0]
const ticket = computed(() => ticketStore.currentTicket)
const latestQuotation = computed(() => qpStore.ticketQuotations[0] || null)

const quotationSubtotal = computed(() =>
  quotationForm.items.reduce(
    (sum, item) => sum + Number(item.quantity || 0) * Number(item.unit_price || 0),
    0
  )
)

const quotationGrandTotal = computed(() =>
  Math.max(0, quotationSubtotal.value - Number(quotationForm.discount || 0))
)

const canCreateNewQuotation = computed(() => {
  if (!latestQuotation.value) return true
  return ['rejected', 'expired'].includes(latestQuotation.value.status)
})

async function loadWorkspace() {
  loading.value = true
  loadError.value = ''
  try {
    const t = await ticketStore.fetchTicket(ticketId.value)
    diagnosisForm.support_method = t.support_method || 'remote'
    diagnosisForm.support_method_reason = t.support_method_reason || ''
    resolveForm.root_cause = t.root_cause || ''
    resolveForm.resolution_notes = t.resolution_notes || ''
    appointmentForm.appointment_date = todayStr
    if (t.service_location_id) {
      appointmentForm.service_location_id = t.service_location_id
    }

    await Promise.all([
      ticketStore.fetchCallLogs(ticketId.value),
      ticketStore.fetchAppointments(ticketId.value),
      ticketStore.fetchRequesterLocations(ticketId.value),
      ticketStore.fetchComments(ticketId.value),
      ticketStore.fetchAttachments(ticketId.value),
      ticketStore.fetchWorkLogs(ticketId.value),
      qpStore.fetchTicketQuotations(ticketId.value),
      qpStore.fetchTicketPayments(ticketId.value),
    ])

    showQuotationForm.value = !qpStore.ticketQuotations.length

    if (!appointmentForm.service_location_id && ticketStore.requesterLocations.length) {
      appointmentForm.service_location_id = ticketStore.requesterLocations[0].id
    }
  } catch (err) {
    loadError.value = err.response?.data?.message || 'Unable to load ticket workspace.'
  } finally {
    loading.value = false
  }
}

watch(ticketId, loadWorkspace)
onMounted(loadWorkspace)

function openCallModal() {
  callError.value = ''
  callForm.phone_number = ticket.value?.contact_phone || ''
  callForm.call_purpose = 'diagnosis'
  callForm.call_summary = ''
  callForm.called_at = new Date().toISOString().slice(0, 16)
  callModalOpen.value = true
}

async function submitCallLog() {
  callError.value = ''
  const validation = collectFieldErrors({
    phone_number: validatePhoneNumber(callForm.phone_number, { required: true, label: 'Phone number' }),
    call_purpose: validateTextLength(callForm.call_purpose, {
      required: true,
      min: 3,
      max: 100,
      label: 'Call purpose',
    }),
    call_summary: validateTextLength(callForm.call_summary, {
      required: true,
      min: 5,
      max: 1000,
      multiline: true,
      label: 'Call summary',
    }),
  })
  if (!validation.valid) {
    callError.value = validation.firstError
    return
  }

  savingCall.value = true
  try {
    await ticketStore.createCallLog(ticketId.value, {
      phone_number: normalizePhoneNumber(callForm.phone_number),
      call_purpose: sanitizeSingleLine(callForm.call_purpose),
      call_summary: sanitizeMultiLine(callForm.call_summary),
      called_at: callForm.called_at || null,
    })
    toast.show('Phone call logged successfully.')
    callModalOpen.value = false
  } catch (err) {
    callError.value =
      err.response?.data?.errors
        ? Object.values(err.response.data.errors).flat()[0]
        : err.response?.data?.message || 'Failed to log phone call.'
  } finally {
    savingCall.value = false
  }
}

async function submitDiagnosis() {
  diagnosisError.value = ''
  const errMsg = validateTextLength(diagnosisForm.support_method_reason, {
    required: true,
    min: 10,
    max: 1000,
    multiline: true,
    label: 'Diagnosis reason',
  })
  if (errMsg) {
    diagnosisError.value = errMsg
    return
  }

  savingDiagnosis.value = true
  try {
    await ticketStore.saveDiagnosis(ticketId.value, {
      support_method: diagnosisForm.support_method,
      support_method_reason: sanitizeMultiLine(diagnosisForm.support_method_reason),
    })
    toast.show('Diagnosis and support method saved.')
  } catch (err) {
    diagnosisError.value =
      err.response?.data?.errors?.support_method_reason?.[0] ||
      err.response?.data?.message ||
      'Failed to save diagnosis.'
  } finally {
    savingDiagnosis.value = false
  }
}

function validateAppointmentPayload(data) {
  const timePattern = /^([01]\d|2[0-3]):[0-5]\d$/
  if (!data.service_location_id) return 'Please select a service location.'
  if (!data.appointment_date || data.appointment_date < todayStr) {
    return 'Appointment date must be today or a future date.'
  }
  if (!timePattern.test(String(data.start_time || ''))) {
    return 'Start time must use HH:MM format.'
  }
  if (data.end_time) {
    if (!timePattern.test(String(data.end_time))) {
      return 'End time must use HH:MM format.'
    }
    if (data.end_time <= data.start_time) {
      return 'End time must be after start time.'
    }
  }
  return validateTextLength(data.notes, {
    required: false,
    max: 1000,
    multiline: true,
    label: 'Appointment notes',
  })
}

async function submitAppointment() {
  appointmentError.value = ''
  const errMsg = validateAppointmentPayload(appointmentForm)
  if (errMsg) {
    appointmentError.value = errMsg
    return
  }

  savingAppointment.value = true
  try {
    await ticketStore.createAppointment(ticketId.value, {
      service_location_id: Number(appointmentForm.service_location_id),
      appointment_date: appointmentForm.appointment_date,
      start_time: appointmentForm.start_time,
      end_time: appointmentForm.end_time || null,
      notes: sanitizeMultiLine(appointmentForm.notes) || null,
    })
    appointmentForm.notes = ''
    toast.show('Physical visit appointment scheduled.')
  } catch (err) {
    const errors = err.response?.data?.errors
    const firstFieldError = errors ? Object.values(errors).flat()[0] : null
    appointmentError.value =
      firstFieldError || err.response?.data?.message || 'Unable to schedule appointment.'
  } finally {
    savingAppointment.value = false
  }
}

function openRescheduleModal(appt) {
  editingAppointment.value = appt
  editApptForm.service_location_id = appt.service_location_id
  editApptForm.appointment_date = appt.appointment_date
  editApptForm.start_time = String(appt.start_time || '').slice(0, 5)
  editApptForm.end_time = appt.end_time ? String(appt.end_time).slice(0, 5) : ''
  editApptForm.notes = appt.notes || ''
}

async function submitReschedule() {
  if (!editingAppointment.value) return
  const errMsg = validateAppointmentPayload(editApptForm)
  if (errMsg) {
    toast.show(errMsg, 'error')
    return
  }

  savingAppointment.value = true
  try {
    await ticketStore.updateAppointment(editingAppointment.value.id, ticketId.value, {
      service_location_id: Number(editApptForm.service_location_id),
      appointment_date: editApptForm.appointment_date,
      start_time: editApptForm.start_time,
      end_time: editApptForm.end_time || null,
      notes: sanitizeMultiLine(editApptForm.notes) || null,
    })
    toast.show('Appointment rescheduled.')
    editingAppointment.value = null
  } catch (err) {
    toast.show(err.response?.data?.message || 'Failed to reschedule appointment.', 'error')
  } finally {
    savingAppointment.value = false
  }
}

async function changeAppointmentStatus(appt, status) {
  try {
    await ticketStore.updateAppointmentStatus(appt.id, ticketId.value, { status })
    toast.show(`Appointment marked as ${status}.`)
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to update appointment status.', 'error')
  }
}

function addQuotationItem() {
  quotationForm.items.push({ item_type: 'service', description: '', quantity: 1, unit_price: 0 })
}

function removeQuotationItem(index) {
  if (quotationForm.items.length > 1) {
    quotationForm.items.splice(index, 1)
  }
}

function startRevisedQuotation() {
  quotationForm.discount = 0
  quotationForm.valid_until = defaultValidUntil
  quotationForm.items = [{ item_type: 'service', description: '', quantity: 1, unit_price: 0 }]
  quotationError.value = ''
  showQuotationForm.value = true
}

async function submitQuotation() {
  quotationError.value = ''

  if (!quotationForm.items.length || quotationForm.items.length > 50) {
    quotationError.value = 'Quotation must have between 1 and 50 line items.'
    return
  }

  for (let i = 0; i < quotationForm.items.length; i += 1) {
    const item = quotationForm.items[i]
    const descErr = validateTextLength(item.description, {
      required: true,
      min: 2,
      max: 255,
      label: `Item #${i + 1} description`,
    })
    if (descErr) {
      quotationError.value = descErr
      return
    }
    const qty = Number(item.quantity)
    const price = Number(item.unit_price)
    if (!Number.isFinite(qty) || qty < 1 || qty > 1000) {
      quotationError.value = `Item #${i + 1} quantity must be between 1 and 1000.`
      return
    }
    if (!Number.isFinite(price) || price < 0 || price > 10000000) {
      quotationError.value = `Item #${i + 1} unit price must be between 0 and 10,000,000.`
      return
    }
  }

  const discountVal = Number(quotationForm.discount || 0)
  if (discountVal < 0 || discountVal > quotationSubtotal.value) {
    quotationError.value = 'Discount cannot exceed the calculated quotation subtotal.'
    return
  }

  if (!quotationForm.valid_until || quotationForm.valid_until < todayStr) {
    quotationError.value = 'Valid until date must be today or a future date.'
    return
  }

  savingQuotation.value = true
  try {
    await qpStore.createQuotation(ticketId.value, {
      discount: discountVal,
      valid_until: quotationForm.valid_until,
      items: quotationForm.items.map((item) => ({
        item_type: item.item_type,
        description: sanitizeSingleLine(item.description),
        quantity: Number(item.quantity),
        unit_price: Number(item.unit_price),
      })),
    })
    toast.show('Quotation submitted for admin approval.')
    showQuotationForm.value = false
  } catch (err) {
    const errors = err.response?.data?.errors
    const firstFieldError = errors ? Object.values(errors).flat()[0] : null
    quotationError.value =
      firstFieldError || err.response?.data?.message || 'Unable to submit quotation.'
  } finally {
    savingQuotation.value = false
  }
}

async function submitResolution() {
  resolveError.value = ''
  const validation = collectFieldErrors({
    root_cause: validateTextLength(resolveForm.root_cause, {
      required: true,
      min: 10,
      max: 2000,
      multiline: true,
      label: 'Root cause',
    }),
    resolution_notes: validateTextLength(resolveForm.resolution_notes, {
      required: true,
      min: 10,
      max: 2000,
      multiline: true,
      label: 'Resolution notes',
    }),
  })
  if (!validation.valid) {
    resolveError.value = validation.firstError
    return
  }

  resolving.value = true
  try {
    await ticketStore.resolveTicket(ticketId.value, {
      root_cause: sanitizeMultiLine(resolveForm.root_cause),
      resolution_notes: sanitizeMultiLine(resolveForm.resolution_notes),
    })
    toast.show('Ticket marked as resolved.')
    notificationStore.fetchNotifications()
  } catch (err) {
    const errors = err.response?.data?.errors
    resolveError.value =
      (errors ? Object.values(errors).flat()[0] : null) ||
      err.response?.data?.message ||
      'Unable to resolve ticket.'
  } finally {
    resolving.value = false
  }
}

async function submitWorkLog() {
  workLogError.value = ''
  const minutes = Number(workLogForm.time_spent_minutes)
  if (!Number.isInteger(minutes) || minutes < 1 || minutes > 1440) {
    workLogError.value = 'Time spent must be between 1 and 1440 minutes.'
    return
  }

  const descErr = validateTextLength(workLogForm.work_description, {
    required: true,
    min: 5,
    max: 1000,
    multiline: true,
    label: 'Work description',
  })
  if (descErr) {
    workLogError.value = descErr
    return
  }

  savingWorkLog.value = true
  try {
    await ticketStore.createWorkLog(ticketId.value, {
      work_type: workLogForm.work_type,
      time_spent_minutes: minutes,
      work_description: sanitizeMultiLine(workLogForm.work_description),
    })
    workLogForm.work_description = ''
    workLogForm.time_spent_minutes = 30
    toast.show('Work log recorded.')
  } catch (err) {
    const errors = err.response?.data?.errors
    workLogError.value =
      (errors ? Object.values(errors).flat()[0] : null) ||
      err.response?.data?.message ||
      'Unable to save work log.'
  } finally {
    savingWorkLog.value = false
  }
}

async function submitReopen(note) {
  reopening.value = true
  reopenError.value = ''
  try {
    await ticketStore.reopenTicket(ticketId.value, { note })
    reopenModalOpen.value = false
    toast.show('Ticket reopened successfully.')
    notificationStore.fetchNotifications()
  } catch (err) {
    reopenError.value = err.response?.data?.message || 'Unable to reopen ticket.'
  } finally {
    reopening.value = false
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

function formatLocationLabel(loc) {
  const parts = [loc.city, loc.sub_city, loc.woreda ? `Woreda ${loc.woreda}` : null, loc.address]
  return parts.filter(Boolean).join(', ')
}
</script>

<template>
  <AppShell>
    <div class="space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <RouterLink
          to="/agent/tickets"
          class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#2563EB]"
        >
          ← Back to Assigned Tickets
        </RouterLink>

        <button
          v-if="ticket"
          type="button"
          class="rounded-lg bg-[#2563EB] px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"
          @click="openCallModal"
        >
          + Log Call
        </button>
      </div>

      <LoadingSkeleton v-if="loading" variant="cards" :rows="4" />

      <div
        v-else-if="loadError"
        class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700"
      >
        {{ loadError }}
      </div>

      <div v-else-if="ticket" class="grid gap-6 lg:grid-cols-12">
        <!-- 65% Left Column -->
        <div class="space-y-5 lg:col-span-8">
          <!-- Ticket Header Card -->
          <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs font-bold text-blue-600">
                {{ ticket.ticket_number }}
              </span>
              <StatusBadge :status="ticket.status" />
              <PriorityBadge :priority="ticket.priority" />
              <PaymentStatusBadge :status="ticket.payment_status" />
              <span
                class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700"
              >
                {{ ticket.category?.name }}
              </span>
            </div>

            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">
              {{ ticket.title }}
            </h2>
          </div>

          <!-- Tab Navigation -->
          <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap border-b border-slate-200 px-4">
              <button
                type="button"
                class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'overview'
                    ? 'border-blue-600 text-blue-600'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                "
                @click="activeTab = 'overview'"
              >
                Overview &amp; Comments
                <span
                  class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700"
                >
                  {{ ticketStore.comments.length }}
                </span>
              </button>
              <button
                type="button"
                class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'calls'
                    ? 'border-blue-600 text-blue-600'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                "
                @click="activeTab = 'calls'"
              >
                Phone Call Logs
                <span
                  class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700"
                >
                  {{ ticketStore.callLogs.length }}
                </span>
              </button>
              <button
                type="button"
                class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'quotations'
                    ? 'border-blue-600 text-blue-600'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                "
                @click="activeTab = 'quotations'"
              >
                Quotation Builder
                <span
                  class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700"
                >
                  {{ qpStore.ticketQuotations.length }}
                </span>
              </button>
              <button
                type="button"
                class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'worklogs'
                    ? 'border-blue-600 text-blue-600'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                "
                @click="activeTab = 'worklogs'"
              >
                Work Logs
                <span
                  class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700"
                >
                  {{ ticketStore.workLogs.length }}
                </span>
              </button>
              <button
                type="button"
                class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'appointments'
                    ? 'border-blue-600 text-blue-600'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                "
                @click="activeTab = 'appointments'"
              >
                Appointments
                <span
                  class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700"
                >
                  {{ ticketStore.appointments.length }}
                </span>
              </button>
            </div>

            <!-- Overview Tab -->
            <div v-if="activeTab === 'overview'" class="space-y-6 p-6">
              <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                  Issue Description
                </h3>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                  {{ ticket.description }}
                </p>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-[#E2E8F0] bg-slate-50 p-3.5 text-xs">
                  <p class="font-semibold uppercase text-slate-500">Requester Preference</p>
                  <p class="mt-1 font-medium capitalize text-slate-900">
                    {{ (ticket.preferred_support_method || 'no_preference').replace('_', ' ') }}
                  </p>
                </div>

                <div class="rounded-lg border border-[#E2E8F0] bg-slate-50 p-3.5 text-xs">
                  <p class="font-semibold uppercase text-slate-500">Diagnosed Support Method</p>
                  <p class="mt-1 font-medium capitalize text-slate-900">
                    {{ ticket.support_method || 'Pending Diagnosis' }}
                  </p>
                  <p v-if="ticket.support_method_reason" class="mt-1 text-slate-600">
                    {{ ticket.support_method_reason }}
                  </p>
                </div>
              </div>

              <div v-if="ticket.service_location" class="rounded-lg border border-[#E2E8F0] p-4 text-xs">
                <p class="font-semibold uppercase text-slate-500">Requester Pre-Selected Location</p>
                <p class="mt-1 font-medium text-slate-900">
                  {{ formatLocationLabel(ticket.service_location) }}
                </p>
              </div>

              <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                  Status History Timeline
                </h3>
                <ul class="mt-3 space-y-2.5">
                  <li
                    v-for="item in ticket.histories"
                    :key="item.id"
                    class="flex items-start justify-between gap-3 rounded-lg border border-[#E2E8F0] px-4 py-2.5 text-xs"
                  >
                    <div>
                      <p class="font-semibold uppercase text-slate-900">
                        {{ item.old_status ? `${item.old_status} → ` : '' }}{{ item.new_status }}
                      </p>
                      <p v-if="item.note" class="mt-0.5 text-slate-600">{{ item.note }}</p>
                      <p class="mt-0.5 text-[11px] text-slate-400">
                        by {{ item.changed_by?.name || 'System' }}
                      </p>
                    </div>
                    <span class="font-mono text-[11px] text-slate-400">
                      {{ formatDateTime(item.created_at) }}
                    </span>
                  </li>
                </ul>
              </div>

              <TicketCommentsSection
                :ticket-id="ticket.id"
                :ticket-status="ticket.status"
                :allow-internal-toggle="true"
              />

              <TicketAttachmentsSection
                :ticket-id="ticket.id"
                :ticket-status="ticket.status"
              />
            </div>

            <!-- Phone Call Logs Tab -->
            <div v-else-if="activeTab === 'calls'" class="space-y-4 p-6">
              <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">Phone Diagnosis &amp; Call Logs</h3>
                <button
                  type="button"
                  class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                  @click="openCallModal"
                >
                  + Log Call
                </button>
              </div>

              <div
                v-if="!ticketStore.callLogs.length"
                class="rounded-lg border border-dashed border-[#E2E8F0] p-6 text-center text-xs text-slate-500"
              >
                No phone calls logged yet. Click "+ Log Call" after speaking with the customer.
              </div>

              <ul v-else class="space-y-3">
                <li
                  v-for="call in ticketStore.callLogs"
                  :key="call.id"
                  class="rounded-xl border border-[#E2E8F0] bg-slate-50/70 p-4"
                >
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                      <span
                        class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold capitalize text-[#2563EB] ring-1 ring-blue-200"
                      >
                        {{ call.call_purpose.replace('_', ' ') }}
                      </span>
                      <span class="font-mono text-xs text-slate-600">{{ call.phone_number }}</span>
                    </div>
                    <span class="font-mono text-[11px] text-slate-400">
                      {{ formatDateTime(call.called_at) }}
                    </span>
                  </div>
                  <p class="mt-2 text-sm text-slate-700">{{ call.call_summary }}</p>
                  <p class="mt-1.5 text-[11px] text-slate-500">
                    Logged by {{ call.user?.name || 'Agent' }}
                  </p>
                </li>
              </ul>
            </div>

            <!-- Quotation Builder Tab -->
            <div v-else-if="activeTab === 'quotations'" class="space-y-6 p-6">
              <div
                v-if="ticket.ticket_scope === 'internal'"
                class="rounded-lg border border-blue-200 bg-blue-50/60 p-4 text-xs text-slate-700"
              >
                This is an <span class="font-semibold">Internal Employee</span> ticket — quotations
                and upfront payment are typically not required.
              </div>

              <!-- Existing Quotations Summary -->
              <div v-if="qpStore.ticketQuotations.length" class="space-y-4">
                <div class="flex items-center justify-between">
                  <h3 class="text-sm font-semibold text-slate-900">Submitted Quotations</h3>
                  <button
                    v-if="canCreateNewQuotation && !showQuotationForm"
                    type="button"
                    class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                    @click="startRevisedQuotation"
                  >
                    + Create Revised Quotation
                  </button>
                </div>

                <div
                  v-for="q in qpStore.ticketQuotations"
                  :key="q.id"
                  class="rounded-xl border border-[#E2E8F0] p-4"
                >
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                      <span class="font-mono text-xs font-bold text-slate-900">
                        Quotation #{{ q.id }}
                      </span>
                      <QuotationStatusBadge :status="q.status" />
                    </div>
                    <span class="font-mono text-xs text-slate-500">
                      Valid until: {{ q.valid_until || '—' }}
                    </span>
                  </div>

                  <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                      <thead class="text-slate-500">
                        <tr>
                          <th class="py-1.5 text-left font-medium">Type</th>
                          <th class="py-1.5 text-left font-medium">Description</th>
                          <th class="py-1.5 text-right font-medium">Qty</th>
                          <th class="py-1.5 text-right font-medium">Unit Price</th>
                          <th class="py-1.5 text-right font-medium">Total</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in q.items" :key="item.id">
                          <td class="py-2 capitalize text-slate-600">{{ item.item_type }}</td>
                          <td class="py-2 font-medium text-slate-900">{{ item.description }}</td>
                          <td class="py-2 text-right font-mono">{{ item.quantity }}</td>
                          <td class="py-2 text-right font-mono">
                            {{ formatMoney(item.unit_price) }}
                          </td>
                          <td class="py-2 text-right font-mono font-semibold text-slate-900">
                            {{ formatMoney(item.total_price) }}
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <div
                    class="mt-3 flex flex-wrap items-center justify-end gap-4 border-t border-[#E2E8F0] pt-3 text-xs"
                  >
                    <span class="text-slate-600">
                      Subtotal: <strong class="font-mono">{{ formatMoney(q.subtotal) }}</strong>
                    </span>
                    <span class="text-slate-600">
                      Discount: <strong class="font-mono">-{{ formatMoney(q.discount) }}</strong>
                    </span>
                    <span class="text-sm font-bold text-slate-900">
                      Grand Total:
                      <span class="font-mono text-[#2563EB]">{{ formatMoney(q.total_amount) }}</span>
                    </span>
                  </div>

                  <p v-if="q.admin_notes" class="mt-2 rounded bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    <strong>Admin Note:</strong> {{ q.admin_notes }}
                  </p>
                  <p v-if="q.customer_notes" class="mt-2 rounded bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    <strong>Customer Note:</strong> {{ q.customer_notes }}
                  </p>
                </div>
              </div>

              <!-- Dynamic Quotation Builder Form -->
              <form
                v-if="showQuotationForm"
                class="space-y-4 rounded-xl border border-[#E2E8F0] bg-slate-50/70 p-5"
                @submit.prevent="submitQuotation"
              >
                <div class="flex items-center justify-between">
                  <h3 class="text-sm font-bold text-slate-900">New Itemized Quotation</h3>
                  <button
                    type="button"
                    class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#2563EB] hover:bg-blue-50"
                    @click="addQuotationItem"
                  >
                    + Add Line Item
                  </button>
                </div>

                <div
                  v-if="quotationError"
                  class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                >
                  {{ quotationError }}
                </div>

                <div class="space-y-2.5">
                  <div
                    v-for="(item, idx) in quotationForm.items"
                    :key="idx"
                    class="grid gap-2.5 rounded-lg border border-[#E2E8F0] bg-white p-3 sm:grid-cols-12"
                  >
                    <div class="sm:col-span-2">
                      <label class="block text-[11px] font-medium text-slate-600">Type</label>
                      <select
                        v-model="item.item_type"
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-2 py-1.5 text-xs"
                      >
                        <option value="service">Service</option>
                        <option value="labor">Labor</option>
                        <option value="transport">Transport</option>
                        <option value="parts">Parts</option>
                        <option value="other">Other</option>
                      </select>
                    </div>

                    <div class="sm:col-span-4">
                      <label class="block text-[11px] font-medium text-slate-600">
                        Description *
                      </label>
                      <input
                        v-model="item.description"
                        type="text"
                        required
                        placeholder="e.g., Diagnostic & Labor"
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs"
                      />
                    </div>

                    <div class="sm:col-span-2">
                      <label class="block text-[11px] font-medium text-slate-600">Qty *</label>
                      <input
                        v-model.number="item.quantity"
                        type="number"
                        min="1"
                        step="0.01"
                        required
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 font-mono text-xs"
                      />
                    </div>

                    <div class="sm:col-span-2">
                      <label class="block text-[11px] font-medium text-slate-600">
                        Unit Price (ETB) *
                      </label>
                      <input
                        v-model.number="item.unit_price"
                        type="number"
                        min="0"
                        step="0.01"
                        required
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 font-mono text-xs"
                      />
                    </div>

                    <div class="flex items-end justify-between gap-2 sm:col-span-2">
                      <div>
                        <p class="text-[11px] font-medium text-slate-500">Line Total</p>
                        <p class="mt-1 font-mono text-xs font-bold text-slate-900">
                          {{ formatMoney(Number(item.quantity || 0) * Number(item.unit_price || 0)) }}
                        </p>
                      </div>
                      <button
                        v-if="quotationForm.items.length > 1"
                        type="button"
                        class="rounded px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50"
                        @click="removeQuotationItem(idx)"
                      >
                        ✕
                      </button>
                    </div>
                  </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                  <div>
                    <label class="block text-xs font-medium text-slate-700">Discount (ETB)</label>
                    <input
                      v-model.number="quotationForm.discount"
                      type="number"
                      min="0"
                      step="0.01"
                      class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 font-mono text-sm"
                    />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-slate-700">Valid Until *</label>
                    <input
                      v-model="quotationForm.valid_until"
                      type="date"
                      :min="todayStr"
                      required
                      class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
                    />
                  </div>
                </div>

                <div
                  class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-[#E2E8F0] bg-white p-4"
                >
                  <div class="space-y-0.5 text-xs">
                    <p class="text-slate-600">
                      Subtotal: <span class="font-mono font-semibold">{{ formatMoney(quotationSubtotal) }}</span>
                    </p>
                    <p class="text-sm font-bold text-slate-900">
                      Grand Total:
                      <span class="font-mono text-[#2563EB]">
                        {{ formatMoney(quotationGrandTotal) }}
                      </span>
                    </p>
                  </div>

                  <button
                    type="submit"
                    :disabled="savingQuotation"
                    class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                  >
                    {{ savingQuotation ? 'Submitting...' : 'Submit for Admin Approval' }}
                  </button>
                </div>
              </form>
            </div>

            <!-- Work Logs Tab -->
            <div v-else-if="activeTab === 'worklogs'" class="space-y-6 p-6">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h3 class="text-sm font-bold text-slate-900">Engineering Work Logs</h3>
                  <p class="mt-0.5 text-xs text-slate-500">
                    Internal record of remote, physical, and investigative technical hours.
                  </p>
                </div>
                <div
                  class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-[#2563EB]"
                >
                  <span>Total Time Logged:</span>
                  <span class="font-mono font-bold">{{ formattedTotalTime }}</span>
                </div>
              </div>

              <form
                class="space-y-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4"
                @submit.prevent="submitWorkLog"
              >
                <div class="flex items-center justify-between">
                  <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                    + Add Work Log
                  </h4>
                </div>

                <div
                  v-if="workLogError"
                  class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                >
                  {{ workLogError }}
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Work Type</label>
                    <select
                      v-model="workLogForm.work_type"
                      class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#2563EB] focus:outline-none"
                    >
                      <option value="remote">Remote Support</option>
                      <option value="physical">Physical Support</option>
                      <option value="investigation">Investigation / Triage</option>
                    </select>
                  </div>
                  <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">
                      Time Spent (minutes)
                    </label>
                    <input
                      v-model.number="workLogForm.time_spent_minutes"
                      type="number"
                      min="1"
                      required
                      class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[#2563EB] focus:outline-none"
                    />
                  </div>
                </div>

                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700">Description</label>
                  <textarea
                    v-model="workLogForm.work_description"
                    rows="2"
                    required
                    placeholder="Describe diagnostics, configuration changes, or repairs performed..."
                    class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#2563EB] focus:outline-none"
                  />
                </div>

                <div class="flex justify-end">
                  <button
                    type="submit"
                    :disabled="savingWorkLog"
                    class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                  >
                    {{ savingWorkLog ? 'Saving...' : 'Add Work Log' }}
                  </button>
                </div>
              </form>

              <div
                v-if="ticketStore.workLogs.length === 0"
                class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-xs text-slate-500"
              >
                No work logs recorded yet for this ticket.
              </div>

              <div v-else class="space-y-3">
                <div
                  v-for="log in ticketStore.workLogs"
                  :key="log.id"
                  class="rounded-lg border border-[#E2E8F0] bg-white p-4"
                >
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                      <span
                        class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold capitalize text-slate-700"
                      >
                        {{ log.work_type }}
                      </span>
                      <span
                        class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#2563EB]"
                      >
                        {{ log.time_spent_minutes }} min
                      </span>
                    </div>
                    <span class="text-xs text-slate-400">
                      {{ log.user?.name || 'Staff' }} · {{ formatDateTime(log.created_at) }}
                    </span>
                  </div>
                  <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                    {{ log.work_description }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Appointments Tab -->
            <div v-else-if="activeTab === 'appointments'" class="space-y-4 p-6">
              <h3 class="text-sm font-semibold text-slate-900">Scheduled Onsite Visits</h3>

              <div
                v-if="!ticketStore.appointments.length"
                class="rounded-lg border border-dashed border-[#E2E8F0] p-6 text-center text-xs text-slate-500"
              >
                No physical visit appointments scheduled yet.
              </div>

              <ul v-else class="space-y-3">
                <li
                  v-for="appt in ticketStore.appointments"
                  :key="appt.id"
                  class="rounded-xl border border-[#E2E8F0] p-4"
                >
                  <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-slate-900">
                          {{ appt.appointment_date }} · {{ String(appt.start_time).slice(0, 5) }}
                          <template v-if="appt.end_time">
                            – {{ String(appt.end_time).slice(0, 5) }}
                          </template>
                        </span>
                        <AppointmentStatusBadge :status="appt.status" />
                      </div>
                      <p v-if="appt.service_location" class="mt-1.5 text-xs text-slate-700">
                        {{ formatLocationLabel(appt.service_location) }}
                      </p>
                      <p v-if="appt.notes" class="mt-1 text-xs text-slate-500">{{ appt.notes }}</p>
                    </div>

                    <div
                      v-if="!['completed', 'cancelled'].includes(appt.status)"
                      class="flex flex-wrap gap-1.5"
                    >
                      <button
                        type="button"
                        class="rounded-lg border border-[#E2E8F0] px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        @click="openRescheduleModal(appt)"
                      >
                        Reschedule
                      </button>
                      <button
                        type="button"
                        class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
                        @click="changeAppointmentStatus(appt, 'completed')"
                      >
                        Mark Completed
                      </button>
                      <button
                        type="button"
                        class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
                        @click="changeAppointmentStatus(appt, 'cancelled')"
                      >
                        Cancel
                      </button>
                    </div>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <!-- 35% Right Sticky Action Panel -->
        <aside class="space-y-5 lg:col-span-4">
          <div class="space-y-5 lg:sticky lg:top-22">
            <!-- Payment Gate Banner (Top of Sticky Panel) -->
            <div
              v-if="ticket.ticket_scope === 'internal'"
              class="rounded-xl border border-blue-200 border-l-4 border-l-blue-600 bg-blue-50/70 p-4 shadow-sm"
            >
              <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-700">
                  Payment Gate
                </p>
                <PaymentStatusBadge status="not_required" />
              </div>
              <p class="mt-1.5 text-xs font-medium text-slate-800">
                Internal Ticket — Free (No Payment Required)
              </p>
            </div>

            <div
              v-else-if="!ticket.is_payment_unlocked"
              class="rounded-xl border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50 p-4 shadow-sm"
            >
              <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-900">
                  Payment Locked
                </p>
                <PaymentStatusBadge :status="ticket.payment_status" />
              </div>
              <p class="mt-1.5 text-xs font-medium text-amber-900">
                Awaiting Admin Verification Before Work Completion
              </p>
            </div>

            <div
              v-else
              class="rounded-xl border border-emerald-200 border-l-4 border-l-emerald-600 bg-emerald-50 p-4 shadow-sm"
            >
              <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                  Payment Gate Unlocked
                </p>
                <PaymentStatusBadge :status="ticket.payment_status" />
              </div>
              <p class="mt-1.5 text-xs font-medium text-emerald-900">
                Payment Verified — Ready for Execution &amp; Resolution
              </p>
            </div>

            <!-- Customer Info Card -->
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
              <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                  Customer Info
                </h3>
                <span
                  class="rounded-full px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                  :class="
                    ticket.ticket_scope === 'internal'
                      ? 'bg-slate-100 text-slate-700'
                      : 'bg-indigo-50 text-indigo-700'
                  "
                >
                  {{ ticket.ticket_scope }}
                </span>
              </div>

              <p class="mt-2.5 text-sm font-bold text-slate-900">{{ ticket.requester?.name }}</p>
              <p class="text-xs text-slate-500">{{ ticket.requester?.email }}</p>

              <a
                :href="`tel:${ticket.contact_phone}`"
                class="mt-3 flex items-center justify-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 font-mono text-xs font-semibold text-[#2563EB] transition hover:bg-blue-100"
              >
                Call {{ ticket.contact_phone }}
              </a>

              <div class="mt-3 border-t border-[#E2E8F0] pt-3 text-xs text-slate-600">
                <template v-if="ticket.customer_organization">
                  <span class="font-semibold text-slate-800">Organization:</span>
                  {{ ticket.customer_organization.organization_name }}
                </template>
                <template v-else-if="ticket.requester?.department">
                  <span class="font-semibold text-slate-800">Department:</span>
                  {{ ticket.requester.department.name }}
                </template>
                <template v-else>
                  <span class="font-semibold text-slate-800">Account:</span> Individual Customer
                </template>
              </div>
            </div>

            <!-- Diagnosis & Support Method Card -->
            <form
              class="space-y-3.5 rounded-xl border border-[#E2E8F0] bg-white p-5"
              @submit.prevent="submitDiagnosis"
            >
              <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                Diagnosis &amp; Support Method
              </h3>

              <div
                v-if="diagnosisError"
                class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
              >
                {{ diagnosisError }}
              </div>

              <div class="grid grid-cols-2 gap-2.5">
                <label
                  class="cursor-pointer rounded-xl border p-3 text-center transition"
                  :class="
                    diagnosisForm.support_method === 'remote'
                      ? 'border-[#2563EB] bg-blue-50 text-[#2563EB] ring-1 ring-[#2563EB]'
                      : 'border-[#E2E8F0] text-slate-700 hover:bg-slate-50'
                  "
                >
                  <input
                    v-model="diagnosisForm.support_method"
                    type="radio"
                    value="remote"
                    class="sr-only"
                  />
                  <p class="text-xs font-semibold">Remote Support</p>
                </label>

                <label
                  class="cursor-pointer rounded-xl border p-3 text-center transition"
                  :class="
                    diagnosisForm.support_method === 'physical'
                      ? 'border-[#2563EB] bg-blue-50 text-[#2563EB] ring-1 ring-[#2563EB]'
                      : 'border-[#E2E8F0] text-slate-700 hover:bg-slate-50'
                  "
                >
                  <input
                    v-model="diagnosisForm.support_method"
                    type="radio"
                    value="physical"
                    class="sr-only"
                  />
                  <p class="text-xs font-semibold">Physical Support</p>
                </label>
              </div>

              <div>
                <label class="block text-xs font-medium text-slate-700">
                  Technical Diagnosis Reason *
                </label>
                <textarea
                  v-model="diagnosisForm.support_method_reason"
                  rows="3"
                  required
                  minlength="5"
                  placeholder="Explain why remote or physical support is required..."
                  class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                />
              </div>

              <button
                type="submit"
                :disabled="savingDiagnosis"
                class="w-full rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
              >
                {{ savingDiagnosis ? 'Saving...' : 'Save Diagnosis' }}
              </button>
            </form>

            <!-- Appointment Scheduler Card (only when Physical Support) -->
            <form
              v-if="ticket.support_method === 'physical'"
              class="space-y-3.5 rounded-xl border border-[#E2E8F0] bg-white p-5"
              @submit.prevent="submitAppointment"
            >
              <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                Schedule Physical Visit
              </h3>

              <div
                v-if="appointmentError"
                class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
              >
                {{ appointmentError }}
              </div>

              <div
                v-if="!ticketStore.requesterLocations.length"
                class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800"
              >
                This requester has not added a saved service location yet. Ask them via phone or
                comments to add an address under Service Locations before scheduling.
              </div>

              <template v-else>
                <div>
                  <label class="block text-xs font-medium text-slate-700">
                    Service Location *
                  </label>
                  <select
                    v-model="appointmentForm.service_location_id"
                    required
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                  >
                    <option value="" disabled>Select saved location</option>
                    <option
                      v-for="loc in ticketStore.requesterLocations"
                      :key="loc.id"
                      :value="loc.id"
                    >
                      {{ formatLocationLabel(loc) }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block text-xs font-medium text-slate-700">
                    Appointment Date *
                  </label>
                  <input
                    v-model="appointmentForm.appointment_date"
                    type="date"
                    :min="todayStr"
                    required
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                  />
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                  <div>
                    <label class="block text-xs font-medium text-slate-700">Start Time *</label>
                    <input
                      v-model="appointmentForm.start_time"
                      type="time"
                      required
                      class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-slate-700">End Time</label>
                    <input
                      v-model="appointmentForm.end_time"
                      type="time"
                      class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                    />
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-medium text-slate-700">Visit Notes</label>
                  <textarea
                    v-model="appointmentForm.notes"
                    rows="2"
                    placeholder="Tools, parts, or contact person details..."
                    class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                  />
                </div>

                <button
                  type="submit"
                  :disabled="savingAppointment"
                  class="w-full rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                >
                  {{ savingAppointment ? 'Scheduling...' : 'Schedule Appointment' }}
                </button>
              </template>
            </form>

            <!-- Resolution Box (Gated by Payment Verification) -->
            <div class="space-y-3.5 rounded-xl border border-[#E2E8F0] bg-white p-5">
              <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                  Resolution Box
                </h3>
                <span
                  v-if="ticket.ticket_scope === 'external' && !ticket.is_payment_unlocked"
                  class="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800"
                >
                  Locked
                </span>
                <span
                  v-else-if="['resolved', 'closed'].includes(ticket.status)"
                  class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800"
                >
                  {{ ticket.status === 'closed' ? 'Closed' : 'Resolved' }}
                </span>
              </div>

              <div v-if="['resolved', 'closed'].includes(ticket.status)" class="space-y-3">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
                  <p class="font-semibold text-emerald-900">Root Cause</p>
                  <p class="mt-0.5 whitespace-pre-line text-emerald-800">
                    {{ ticket.root_cause || '—' }}
                  </p>
                  <p class="mt-2.5 font-semibold text-emerald-900">Resolution Notes</p>
                  <p class="mt-0.5 whitespace-pre-line text-emerald-800">
                    {{ ticket.resolution_notes || '—' }}
                  </p>
                </div>

                <button
                  type="button"
                  class="w-full rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                  @click="reopenError = ''; reopenModalOpen = true"
                >
                  Reopen Ticket
                </button>
              </div>

              <form v-else class="space-y-3.5" @submit.prevent="submitResolution">
                <div
                  v-if="ticket.ticket_scope === 'external' && !ticket.is_payment_unlocked"
                  class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800"
                >
                  Blocked until Admin verifies payment.
                </div>

                <div
                  v-if="resolveError"
                  class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                >
                  {{ resolveError }}
                </div>

                <fieldset :disabled="!ticket.is_payment_unlocked || resolving" class="space-y-3 disabled:opacity-55">
                  <div>
                    <label class="block text-xs font-medium text-slate-700">Root Cause *</label>
                    <textarea
                      v-model="resolveForm.root_cause"
                      rows="2"
                      required
                      placeholder="Root cause identified..."
                      class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-slate-700">Resolution Notes *</label>
                    <textarea
                      v-model="resolveForm.resolution_notes"
                      rows="3"
                      required
                      placeholder="Steps performed to fix the issue..."
                      class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs focus:border-[#2563EB] focus:outline-none"
                    />
                  </div>
                  <button
                    type="submit"
                    class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                  >
                    {{ resolving ? 'Resolving...' : 'Mark as Resolved' }}
                  </button>
                </fieldset>
              </form>

              <ReopenTicketModal
                :open="reopenModalOpen"
                :submitting="reopening"
                :error-message="reopenError"
                @close="reopenModalOpen = false"
                @submit="submitReopen"
              />
            </div>
          </div>
        </aside>
      </div>
    </div>

    <!-- Log Phone Call Modal -->
    <div v-if="callModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="callModalOpen = false" />
      <div
        class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white shadow-xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <h3 class="text-base font-bold text-slate-900">Log Phone Call</h3>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100"
            @click="callModalOpen = false"
          >
            ✕
          </button>
        </div>

        <form class="space-y-4 p-6" @submit.prevent="submitCallLog">
          <div
            v-if="callError"
            class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
          >
            {{ callError }}
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Phone Number *</label>
            <input
              v-model="callForm.phone_number"
              type="tel"
              required
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Call Purpose *</label>
            <select
              v-model="callForm.call_purpose"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
            >
              <option value="diagnosis">Phone Diagnosis</option>
              <option value="quotation_discussion">Quotation Discussion</option>
              <option value="appointment_confirmation">Appointment Confirmation</option>
              <option value="follow_up">Follow Up</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Called At</label>
            <input
              v-model="callForm.called_at"
              type="datetime-local"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Call Summary *</label>
            <textarea
              v-model="callForm.call_summary"
              rows="4"
              required
              placeholder="Summarize symptoms discussed, troubleshooting steps, and next action..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>

          <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="callModalOpen = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="savingCall"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              {{ savingCall ? 'Saving...' : 'Save Call Log' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Reschedule Appointment Modal -->
    <div v-if="editingAppointment" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="editingAppointment = null" />
      <div
        class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white shadow-xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <h3 class="text-base font-bold text-slate-900">Reschedule Appointment</h3>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100"
            @click="editingAppointment = null"
          >
            ✕
          </button>
        </div>

        <form class="space-y-4 p-6" @submit.prevent="submitReschedule">
          <div>
            <label class="block text-xs font-medium text-slate-700">Location *</label>
            <select
              v-model="editApptForm.service_location_id"
              required
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
            >
              <option
                v-for="loc in ticketStore.requesterLocations"
                :key="loc.id"
                :value="loc.id"
              >
                {{ formatLocationLabel(loc) }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Date *</label>
            <input
              v-model="editApptForm.appointment_date"
              type="date"
              :min="todayStr"
              required
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-slate-700">Start Time *</label>
              <input
                v-model="editApptForm.start_time"
                type="time"
                required
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700">End Time</label>
              <input
                v-model="editApptForm.end_time"
                type="time"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Notes</label>
            <textarea
              v-model="editApptForm.notes"
              rows="2"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
          </div>

          <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="editingAppointment = null"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="savingAppointment"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              Save Reschedule
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

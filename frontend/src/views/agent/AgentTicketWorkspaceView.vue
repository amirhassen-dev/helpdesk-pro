<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const ticketStore = useTicketStore()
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

const todayStr = new Date().toISOString().split('T')[0]
const ticket = computed(() => ticketStore.currentTicket)

async function loadWorkspace() {
  loading.value = true
  loadError.value = ''
  try {
    const t = await ticketStore.fetchTicket(ticketId.value)
    diagnosisForm.support_method = t.support_method || 'remote'
    diagnosisForm.support_method_reason = t.support_method_reason || ''
    appointmentForm.appointment_date = todayStr
    if (t.service_location_id) {
      appointmentForm.service_location_id = t.service_location_id
    }

    await Promise.all([
      ticketStore.fetchCallLogs(ticketId.value),
      ticketStore.fetchAppointments(ticketId.value),
      ticketStore.fetchRequesterLocations(ticketId.value),
    ])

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
  savingCall.value = true
  callError.value = ''
  try {
    await ticketStore.createCallLog(ticketId.value, {
      phone_number: callForm.phone_number,
      call_purpose: callForm.call_purpose,
      call_summary: callForm.call_summary,
      called_at: callForm.called_at || null,
    })
    toast.show('Phone call logged successfully.')
    callModalOpen.value = false
  } catch (err) {
    callError.value = err.response?.data?.message || 'Failed to log phone call.'
  } finally {
    savingCall.value = false
  }
}

async function submitDiagnosis() {
  savingDiagnosis.value = true
  diagnosisError.value = ''
  try {
    await ticketStore.saveDiagnosis(ticketId.value, {
      support_method: diagnosisForm.support_method,
      support_method_reason: diagnosisForm.support_method_reason,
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

async function submitAppointment() {
  savingAppointment.value = true
  appointmentError.value = ''
  try {
    await ticketStore.createAppointment(ticketId.value, {
      service_location_id: Number(appointmentForm.service_location_id),
      appointment_date: appointmentForm.appointment_date,
      start_time: appointmentForm.start_time,
      end_time: appointmentForm.end_time || null,
      notes: appointmentForm.notes || null,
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
  savingAppointment.value = true
  try {
    await ticketStore.updateAppointment(editingAppointment.value.id, ticketId.value, {
      service_location_id: Number(editApptForm.service_location_id),
      appointment_date: editApptForm.appointment_date,
      start_time: editApptForm.start_time,
      end_time: editApptForm.end_time || null,
      notes: editApptForm.notes || null,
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

      <div
        v-if="loading"
        class="rounded-xl border border-[#E2E8F0] bg-white p-10 text-center text-sm text-slate-500"
      >
        Loading ticket workspace...
      </div>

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
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs font-bold text-[#2563EB]">
                {{ ticket.ticket_number }}
              </span>
              <StatusBadge :status="ticket.status" />
              <PriorityBadge :priority="ticket.priority" />
              <span
                class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-[#2563EB]"
              >
                {{ ticket.category?.name }}
              </span>
            </div>

            <h2 class="mt-3 text-xl font-bold text-slate-900">{{ ticket.title }}</h2>
          </div>

          <!-- Tab Navigation -->
          <div class="rounded-xl border border-[#E2E8F0] bg-white">
            <div class="flex border-b border-[#E2E8F0] px-4">
              <button
                type="button"
                class="border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'overview'
                    ? 'border-[#2563EB] text-[#2563EB]'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                "
                @click="activeTab = 'overview'"
              >
                Overview
              </button>
              <button
                type="button"
                class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="
                  activeTab === 'calls'
                    ? 'border-[#2563EB] text-[#2563EB]'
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
                  activeTab === 'appointments'
                    ? 'border-[#2563EB] text-[#2563EB]'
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

            <!-- Appointments Tab -->
            <div v-else class="space-y-4 p-6">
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

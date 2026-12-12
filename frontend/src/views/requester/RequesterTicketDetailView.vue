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
const errorMessage = ref('')
const editing = ref(false)
const savingEdit = ref(false)

// Optional appointment note modal when rescheduling/cancelling
const actionAppt = ref(null)
const actionStatus = ref('')
const actionNotes = ref('')
const updatingAppt = ref(false)

const editForm = reactive({
  title: '',
  category_id: '',
  priority: 'medium',
  contact_phone: '',
  preferred_support_method: 'no_preference',
  description: '',
})

const ticket = computed(() => ticketStore.currentTicket)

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
    await ticketStore.fetchAppointments(ticketId.value)
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Unable to load ticket details.'
  } finally {
    loading.value = false
  }
}

watch(ticketId, loadDetails)
onMounted(loadDetails)

async function saveEdit() {
  savingEdit.value = true
  try {
    await ticketStore.updateTicket(ticketId.value, {
      ...editForm,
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

        <button
          v-if="ticket && ticket.status === 'open' && !editing"
          type="button"
          class="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
          @click="editing = true"
        >
          Edit Open Ticket
        </button>
      </div>

      <div
        v-if="loading"
        class="rounded-xl border border-[#E2E8F0] bg-white p-10 text-center text-sm text-slate-500"
      >
        Loading ticket details...
      </div>

      <div
        v-else-if="errorMessage"
        class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700"
      >
        {{ errorMessage }}
      </div>

      <div v-else-if="ticket" class="grid gap-6 lg:grid-cols-12">
        <!-- Main Column -->
        <div class="space-y-5 lg:col-span-8">
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs font-bold text-[#2563EB]">
                {{ ticket.ticket_number }}
              </span>
              <StatusBadge :status="ticket.status" />
              <PriorityBadge :priority="ticket.priority" />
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

          <!-- Physical Visit Appointments -->
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
            <h3 class="text-sm font-bold text-slate-900">Physical Visit Appointments</h3>

            <div
              v-if="!ticketStore.appointments.length"
              class="mt-3 rounded-lg border border-dashed border-[#E2E8F0] p-5 text-center text-xs text-slate-500"
            >
              No physical visit appointments scheduled for this ticket.
            </div>

            <ul v-else class="mt-4 space-y-3">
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
                      {{ appt.service_location.city }}, {{ appt.service_location.sub_city }} —
                      {{ appt.service_location.address }}
                    </p>
                    <p v-if="appt.notes" class="mt-1 text-xs text-slate-500">{{ appt.notes }}</p>
                  </div>

                  <div
                    v-if="!['completed', 'cancelled'].includes(appt.status)"
                    class="flex flex-wrap gap-2"
                  >
                    <button
                      v-if="appt.status !== 'confirmed'"
                      type="button"
                      :disabled="updatingAppt"
                      class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                      @click="confirmAppointment(appt)"
                    >
                      Confirm Visit
                    </button>
                    <button
                      type="button"
                      :disabled="updatingAppt"
                      class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100"
                      @click="openNoteAction(appt, 'rescheduled')"
                    >
                      Request Reschedule
                    </button>
                    <button
                      type="button"
                      :disabled="updatingAppt"
                      class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
                      @click="openNoteAction(appt, 'cancelled')"
                    >
                      Cancel
                    </button>
                  </div>
                </div>
              </li>
            </ul>
          </div>

          <!-- Status History -->
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-6">
            <h3 class="text-sm font-bold text-slate-900">Status History</h3>
            <ul class="mt-3 space-y-2.5">
              <li
                v-for="item in ticket.histories"
                :key="item.id"
                class="flex items-start justify-between gap-3 rounded-lg border border-[#E2E8F0] px-4 py-2.5 text-xs"
              >
                <div>
                  <span class="font-semibold uppercase text-slate-900">
                    {{ item.old_status ? `${item.old_status} → ` : '' }}{{ item.new_status }}
                  </span>
                  <p v-if="item.note" class="mt-0.5 text-slate-600">{{ item.note }}</p>
                </div>
                <span class="font-mono text-[11px] text-slate-400">
                  {{ formatDateTime(item.created_at) }}
                </span>
              </li>
            </ul>
          </div>
        </div>

        <!-- Side Summary -->
        <aside class="space-y-4 lg:col-span-4">
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 text-xs">
            <h3 class="font-bold uppercase tracking-wider text-slate-500">Assigned Specialist</h3>
            <p class="mt-2 text-sm font-semibold text-slate-900">
              {{ ticket.agent?.name || 'Awaiting Assignment' }}
            </p>
            <p v-if="ticket.agent?.agent_profile" class="mt-0.5 text-slate-600">
              {{ ticket.agent.agent_profile.specialization_title }}
            </p>
          </div>

          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 text-xs">
            <h3 class="font-bold uppercase tracking-wider text-slate-500">Support Method</h3>
            <p class="mt-2 text-sm font-semibold capitalize text-slate-900">
              {{ ticket.support_method || 'Diagnosis Pending' }}
            </p>
            <p v-if="ticket.support_method_reason" class="mt-1 text-slate-600">
              {{ ticket.support_method_reason }}
            </p>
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
  </AppShell>
</template>

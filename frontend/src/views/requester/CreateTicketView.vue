<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import { useAuthStore } from '@/stores/auth'
import { useServiceLocationStore } from '@/stores/serviceLocations'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'

const auth = useAuthStore()
const locationStore = useServiceLocationStore()
const ticketStore = useTicketStore()
const toast = useToastStore()
const router = useRouter()

const submitting = ref(false)
const formError = ref('')
const fieldErrors = ref({})

const form = reactive({
  title: '',
  category_id: '',
  priority: 'medium',
  contact_phone: auth.user?.phone || '',
  preferred_support_method: 'no_preference',
  service_location_id: '',
  description: '',
})

const supportMethods = [
  {
    value: 'no_preference',
    title: 'No Preference',
    desc: 'Let the assigned specialist choose the best resolution path.',
  },
  {
    value: 'remote',
    title: 'Remote Support',
    desc: 'Phone diagnosis and remote screen/configuration assistance.',
  },
  {
    value: 'physical',
    title: 'Physical Visit',
    desc: 'Onsite technician visit for hardware, cabling, or printers.',
  },
]

onMounted(async () => {
  await Promise.all([ticketStore.fetchActiveCategories(), locationStore.fetchMyLocations()])
  if (!form.contact_phone && auth.user?.phone) {
    form.contact_phone = auth.user.phone
  }
})

async function submitTicket() {
  submitting.value = true
  formError.value = ''
  fieldErrors.value = {}

  try {
    const res = await ticketStore.createTicket({
      ...form,
      category_id: Number(form.category_id),
      service_location_id:
        form.preferred_support_method === 'physical' && form.service_location_id
          ? Number(form.service_location_id)
          : null,
    })
    const createdNumber = res.data?.ticket_number || 'Ticket'
    toast.show(`${createdNumber} submitted successfully.`)
    router.push('/requester/tickets')
  } catch (err) {
    formError.value = err.response?.data?.message || 'Unable to submit ticket.'
    fieldErrors.value = err.response?.data?.errors || {}
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Create Support Ticket</h2>
        <p class="mt-0.5 text-sm text-slate-600">
          Describe your technical issue so an Admin can match you with a qualified specialist.
        </p>
      </div>

      <div class="grid gap-6 lg:grid-cols-10">
        <!-- 70% Form -->
        <form
          class="space-y-5 rounded-xl border border-[#E2E8F0] bg-white p-6 lg:col-span-7"
          @submit.prevent="submitTicket"
        >
          <div
            v-if="formError"
            class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
          >
            {{ formError }}
          </div>

          <div>
            <label for="ticket-title" class="block text-sm font-medium text-slate-700">
              Ticket Title *
            </label>
            <input
              id="ticket-title"
              v-model="form.title"
              type="text"
              required
              placeholder="e.g., Office printer offline after network change"
              class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.title" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.title[0] }}
            </p>
          </div>

          <div class="grid gap-4 sm:grid-cols-3">
            <div>
              <label for="ticket-category" class="block text-sm font-medium text-slate-700">
                Problem Category *
              </label>
              <select
                id="ticket-category"
                v-model="form.category_id"
                required
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              >
                <option value="" disabled>Select category</option>
                <option v-for="cat in ticketStore.categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
              <p v-if="fieldErrors.category_id" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.category_id[0] }}
              </p>
            </div>

            <div>
              <label for="ticket-priority" class="block text-sm font-medium text-slate-700">
                Priority *
              </label>
              <select
                id="ticket-priority"
                v-model="form.priority"
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              >
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>

            <div>
              <label for="ticket-phone" class="block text-sm font-medium text-slate-700">
                Contact Phone *
              </label>
              <input
                id="ticket-phone"
                v-model="form.contact_phone"
                type="tel"
                required
                placeholder="+251911223344"
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.contact_phone" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.contact_phone[0] }}
              </p>
            </div>
          </div>

          <!-- Conditional Physical Service Location Picker -->
          <div
            v-if="form.preferred_support_method === 'physical'"
            class="rounded-xl border border-blue-200 bg-blue-50/40 p-4"
          >
            <div class="flex items-center justify-between gap-2">
              <label for="ticket-location" class="block text-xs font-semibold text-slate-800">
                Preferred Physical Service Location (Optional)
              </label>
              <RouterLink
                to="/requester/locations"
                class="text-xs font-semibold text-[#2563EB] hover:underline"
              >
                Manage Locations →
              </RouterLink>
            </div>
            <select
              v-if="locationStore.locations.length"
              id="ticket-location"
              v-model="form.service_location_id"
              class="mt-2 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            >
              <option value="">Select a saved address (or confirm later)</option>
              <option v-for="loc in locationStore.locations" :key="loc.id" :value="loc.id">
                {{ loc.city }}, {{ loc.sub_city }} — {{ loc.address }}
              </option>
            </select>
            <p v-else class="mt-1.5 text-xs text-slate-600">
              No saved addresses yet. You can add one under Service Locations before your onsite
              visit.
            </p>
          </div>

          <div>
            <span class="block text-sm font-medium text-slate-700">
              Preferred Support Method
            </span>
            <div class="mt-2 grid gap-3 sm:grid-cols-3">
              <label
                v-for="method in supportMethods"
                :key="method.value"
                class="cursor-pointer rounded-xl border p-3.5 transition"
                :class="
                  form.preferred_support_method === method.value
                    ? 'border-[#2563EB] bg-blue-50/70 ring-1 ring-[#2563EB]'
                    : 'border-[#E2E8F0] bg-white hover:bg-slate-50'
                "
              >
                <input
                  v-model="form.preferred_support_method"
                  type="radio"
                  :value="method.value"
                  class="sr-only"
                />
                <p
                  class="text-xs font-semibold"
                  :class="
                    form.preferred_support_method === method.value
                      ? 'text-[#2563EB]'
                      : 'text-slate-900'
                  "
                >
                  {{ method.title }}
                </p>
                <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                  {{ method.desc }}
                </p>
              </label>
            </div>
          </div>

          <!-- Conditional Physical Service Location Picker -->
          <div
            v-if="form.preferred_support_method === 'physical'"
            class="rounded-xl border border-blue-200 bg-blue-50/40 p-4"
          >
            <div class="flex items-center justify-between gap-2">
              <label for="ticket-location" class="block text-xs font-semibold text-slate-800">
                Preferred Physical Service Location (Optional)
              </label>
              <RouterLink
                to="/requester/locations"
                class="text-xs font-semibold text-[#2563EB] hover:underline"
              >
                Manage Locations →
              </RouterLink>
            </div>
            <select
              v-if="locationStore.locations.length"
              id="ticket-location"
              v-model="form.service_location_id"
              class="mt-2 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            >
              <option value="">Select a saved address (or confirm later)</option>
              <option v-for="loc in locationStore.locations" :key="loc.id" :value="loc.id">
                {{ loc.city }}, {{ loc.sub_city }} — {{ loc.address }}
              </option>
            </select>
            <p v-else class="mt-1.5 text-xs text-slate-600">
              No saved addresses yet. You can add one under Service Locations before your onsite
              visit.
            </p>
          </div>

          <div>
            <label for="ticket-desc" class="block text-sm font-medium text-slate-700">
              Detailed Description *
            </label>
            <textarea
              id="ticket-desc"
              v-model="form.description"
              rows="5"
              required
              placeholder="Include error messages, affected device/service, and when the issue began..."
              class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.description" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.description[0] }}
            </p>
          </div>

          <div class="flex justify-end gap-3 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
              @click="router.push('/requester/tickets')"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="rounded-lg bg-[#2563EB] px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
            >
              {{ submitting ? 'Submitting...' : 'Submit Ticket' }}
            </button>
          </div>
        </form>

        <!-- 30% Quick Tips Card -->
        <aside class="space-y-4 lg:col-span-3">
          <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#2563EB]">
              Quick Tips
            </p>
            <h3 class="mt-1 text-sm font-bold text-slate-900">Before You Submit</h3>
            <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-slate-600">
              <li>
                • <span class="font-semibold text-slate-800">Pick the exact Category:</span> Our
                Admin matches your ticket to specialists certified for that category.
              </li>
              <li>
                • <span class="font-semibold text-slate-800">Confirm your Phone:</span> Agents call
                this number first for rapid phone diagnosis.
              </li>
              <li>
                • <span class="font-semibold text-slate-800">Priority Guide:</span> Reserve
                <span class="font-semibold text-red-600">Critical</span> for total business or
                network outages.
              </li>
              <li>
                • <span class="font-semibold text-slate-800">External Support Policy:</span> If
                quoted work is required, you will review and approve the quotation prior to upfront
                payment.
              </li>
            </ul>
          </div>
        </aside>
      </div>
    </div>
  </AppShell>
</template>

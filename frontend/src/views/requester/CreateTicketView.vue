<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import { useAuthStore } from '@/stores/auth'
import { useServiceLocationStore } from '@/stores/serviceLocations'
import { useTicketStore } from '@/stores/tickets'
import { useToastStore } from '@/stores/toast'
import {
  collectFieldErrors,
  normalizePhoneNumber,
  sanitizeMultiLine,
  sanitizeSingleLine,
  validatePhoneNumber,
  validateTextLength,
  validateUploadFile,
} from '@/utils/validation'

const auth = useAuthStore()
const locationStore = useServiceLocationStore()
const ticketStore = useTicketStore()
const toast = useToastStore()
const router = useRouter()

const submitting = ref(false)
const formError = ref('')
const fieldErrors = ref({})
const stagedFiles = ref([])
const isDragging = ref(false)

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
    desc: 'Let the assigned specialist choose the fastest resolution path.',
  },
  {
    value: 'remote',
    title: 'Remote Support',
    desc: 'Phone diagnosis and remote screen or configuration assistance.',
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

function addFiles(fileList) {
  const incoming = Array.from(fileList || [])
  for (const file of incoming) {
    const fileErr = validateUploadFile(file, {
      required: false,
      allowedExtensions: ['pdf', 'jpg', 'jpeg', 'png', 'txt'],
      label: 'Attachment',
    })
    if (fileErr) {
      toast.show(`${file.name}: ${fileErr}`, 'error')
      continue
    }
    if (!stagedFiles.value.some((f) => f.name === file.name && f.size === file.size)) {
      stagedFiles.value.push(file)
    }
  }
}

function handleFileSelect(event) {
  addFiles(event.target.files)
  event.target.value = ''
}

function handleFileDrop(event) {
  isDragging.value = false
  addFiles(event.dataTransfer?.files)
}

function removeStagedFile(index) {
  stagedFiles.value.splice(index, 1)
}

function formatSize(bytes) {
  if (!bytes) return '0 B'
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`
}

async function submitTicket() {
  formError.value = ''
  fieldErrors.value = {}

  const validation = collectFieldErrors({
    title: validateTextLength(form.title, { required: true, min: 5, max: 200, label: 'Ticket title' }),
    category_id: form.category_id ? null : 'Please select a problem category.',
    priority: ['low', 'medium', 'high', 'critical'].includes(form.priority)
      ? null
      : 'Please select a priority level.',
    contact_phone: validatePhoneNumber(form.contact_phone, { required: true, label: 'Contact phone' }),
    description: validateTextLength(form.description, {
      required: true,
      min: 15,
      max: 5000,
      multiline: true,
      label: 'Detailed description',
    }),
  })
  if (!validation.valid) {
    formError.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  submitting.value = true

  try {
    const res = await ticketStore.createTicket({
      title: sanitizeSingleLine(form.title),
      description: sanitizeMultiLine(form.description),
      category_id: Number(form.category_id),
      priority: form.priority,
      contact_phone: normalizePhoneNumber(form.contact_phone),
      preferred_support_method: form.preferred_support_method || 'no_preference',
      service_location_id:
        form.preferred_support_method === 'physical' && form.service_location_id
          ? Number(form.service_location_id)
          : null,
    })

    const createdId = res.data?.id
    const createdNumber = res.data?.ticket_number || 'Ticket'

    if (createdId && stagedFiles.value.length) {
      let failedUploads = 0
      for (const file of stagedFiles.value) {
        try {
          await ticketStore.uploadAttachment(createdId, file)
        } catch {
          failedUploads++
        }
      }
      if (failedUploads > 0) {
        toast.show(
          `${createdNumber} submitted, though ${failedUploads} attachment(s) could not be uploaded.`,
          'error'
        )
      } else {
        toast.show(`${createdNumber} and attachments submitted successfully.`)
      }
    } else {
      toast.show(`${createdNumber} submitted successfully.`)
    }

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
        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Create Support Ticket</h2>
        <p class="mt-1 text-sm text-slate-600">
          Describe your technical issue so an Admin can match you with a qualified specialist.
        </p>
      </div>

      <div class="grid gap-6 lg:grid-cols-10">
        <!-- 70% Form Card -->
        <form
          class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-7"
          novalidate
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
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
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
                class="mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none"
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
                class="mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none"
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
                class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2 font-mono text-sm focus:border-blue-600 focus:outline-none"
              />
              <p v-if="fieldErrors.contact_phone" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.contact_phone[0] }}
              </p>
            </div>
          </div>

          <!-- Visual Support Preference Cards -->
          <div>
            <span class="block text-sm font-medium text-slate-700">
              Preferred Support Method
            </span>
            <div class="mt-2 grid gap-3 sm:grid-cols-3">
              <label
                v-for="method in supportMethods"
                :key="method.value"
                class="cursor-pointer rounded-xl border p-4 transition"
                :class="
                  form.preferred_support_method === method.value
                    ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600'
                    : 'border-slate-200 bg-white hover:bg-slate-50'
                "
              >
                <input
                  v-model="form.preferred_support_method"
                  type="radio"
                  :value="method.value"
                  class="sr-only"
                />
                <div class="flex items-center justify-between gap-2">
                  <p
                    class="text-xs font-semibold"
                    :class="
                      form.preferred_support_method === method.value
                        ? 'text-blue-700'
                        : 'text-slate-900'
                    "
                  >
                    {{ method.title }}
                  </p>
                  <span
                    class="h-2.5 w-2.5 rounded-full border"
                    :class="
                      form.preferred_support_method === method.value
                        ? 'border-blue-600 bg-blue-600'
                        : 'border-slate-300 bg-white'
                    "
                  />
                </div>
                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-600">
                  {{ method.desc }}
                </p>
              </label>
            </div>
          </div>

          <!-- Smooth Conditional Physical Service Location Picker -->
          <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div
              v-if="form.preferred_support_method === 'physical'"
              class="rounded-xl border border-blue-200 bg-blue-50/50 p-4"
            >
              <div class="flex items-center justify-between gap-2">
                <label for="ticket-location" class="block text-xs font-semibold text-slate-800">
                  Service Location for Onsite Visit (Optional)
                </label>
                <RouterLink
                  to="/requester/locations"
                  class="text-xs font-semibold text-blue-600 hover:underline"
                >
                  Manage Locations →
                </RouterLink>
              </div>
              <select
                v-if="locationStore.locations.length"
                id="ticket-location"
                v-model="form.service_location_id"
                class="mt-2 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
              >
                <option value="">Select a saved address (or confirm later)</option>
                <option v-for="loc in locationStore.locations" :key="loc.id" :value="loc.id">
                  {{ loc.city }}, {{ loc.sub_city }} — {{ loc.address }}
                </option>
              </select>
              <p v-else class="mt-1.5 text-xs text-slate-600">
                No saved addresses yet. Add one under Service Locations before your onsite visit.
              </p>
            </div>
          </Transition>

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
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.description" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.description[0] }}
            </p>
          </div>

          <!-- Drag-and-drop Attachments Area -->
          <div>
            <label class="block text-sm font-medium text-slate-700">
              Attachments (Optional)
            </label>
            <label
              class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-5 text-center transition"
              :class="
                isDragging
                  ? 'border-blue-600 bg-blue-50'
                  : 'border-slate-200 bg-slate-50 hover:bg-slate-100/70'
              "
              @dragover.prevent="isDragging = true"
              @dragleave.prevent="isDragging = false"
              @drop.prevent="handleFileDrop"
            >
              <input
                type="file"
                multiple
                accept=".pdf,.jpg,.jpeg,.png,.txt"
                class="sr-only"
                @change="handleFileSelect"
              />
              <p class="text-xs font-semibold text-slate-700">
                Drag &amp; drop screenshots or logs here, or click to browse
              </p>
              <p class="mt-1 text-[11px] text-slate-500">PDF, JPG, PNG, TXT — max 5MB per file</p>
            </label>

            <ul v-if="stagedFiles.length" class="mt-2.5 space-y-1.5">
              <li
                v-for="(file, idx) in stagedFiles"
                :key="`${file.name}-${file.size}`"
                class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs"
              >
                <span class="truncate font-medium text-slate-800">
                  {{ file.name }}
                  <span class="ml-1 font-mono text-[11px] text-slate-500">
                    ({{ formatSize(file.size) }})
                  </span>
                </span>
                <button
                  type="button"
                  class="text-xs font-medium text-red-600 hover:underline"
                  @click="removeStagedFile(idx)"
                >
                  Remove
                </button>
              </li>
            </ul>
          </div>

          <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
            <button
              type="button"
              class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
              @click="router.push('/requester/tickets')"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
            >
              {{ submitting ? 'Submitting...' : 'Submit Ticket' }}
            </button>
          </div>
        </form>

        <!-- 30% Sticky Support Tips & Response Guide -->
        <aside class="lg:col-span-3">
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:sticky lg:top-22">
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-blue-600">
              Support Tips &amp; Response Guide
            </p>
            <h3 class="mt-1 text-base font-semibold text-slate-900">Before You Submit</h3>
            <ul class="mt-4 space-y-3 text-xs leading-relaxed text-slate-600">
              <li class="rounded-lg bg-slate-50 p-3">
                <p class="font-semibold text-slate-800">1. Pick the Exact Category</p>
                <p class="mt-0.5">
                  Our Admin matches your ticket to specialists certified for that domain.
                </p>
              </li>
              <li class="rounded-lg bg-slate-50 p-3">
                <p class="font-semibold text-slate-800">2. Confirm Your Phone Number</p>
                <p class="mt-0.5">
                  Assigned agents call this number for fast diagnosis and Remote vs. Physical triage.
                </p>
              </li>
              <li class="rounded-lg bg-slate-50 p-3">
                <p class="font-semibold text-slate-800">3. Priority Guidelines</p>
                <p class="mt-0.5">
                  Reserve <span class="font-semibold text-red-600">Critical</span> for total
                  business, firewall, or network outages.
                </p>
              </li>
              <li class="rounded-lg bg-blue-50/70 p-3 text-slate-700">
                <p class="font-semibold text-blue-800">4. Upfront Payment Policy</p>
                <p class="mt-0.5">
                  External quoted services require quotation approval and verified upfront payment
                  before technical execution completes.
                </p>
              </li>
            </ul>
          </div>
        </aside>
      </div>
    </div>
  </AppShell>
</template>

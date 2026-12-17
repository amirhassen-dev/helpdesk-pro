<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppShell from '@/components/AppShell.vue'
import EmptyState from '@/components/EmptyState.vue'
import LoadingSkeleton from '@/components/LoadingSkeleton.vue'
import { useServiceLocationStore } from '@/stores/serviceLocations'
import { useToastStore } from '@/stores/toast'
import { collectFieldErrors, sanitizeMultiLine, sanitizeSingleLine, validateTextLength } from '@/utils/validation'

const store = useServiceLocationStore()
const toast = useToastStore()

const modalOpen = ref(false)
const editingId = ref(null)
const saving = ref(false)
const formError = ref('')
const fieldErrors = ref({})

const form = reactive({
  city: 'Addis Ababa',
  sub_city: '',
  woreda: '',
  house_number: '',
  address: '',
  additional_information: '',
})

const isEdit = computed(() => Boolean(editingId.value))

onMounted(() => {
  store.fetchMyLocations()
})

function openAddModal() {
  editingId.value = null
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    city: 'Addis Ababa',
    sub_city: '',
    woreda: '',
    house_number: '',
    address: '',
    additional_information: '',
  })
  modalOpen.value = true
}

function openEditModal(loc) {
  editingId.value = loc.id
  formError.value = ''
  fieldErrors.value = {}
  Object.assign(form, {
    city: loc.city,
    sub_city: loc.sub_city || '',
    woreda: loc.woreda || '',
    house_number: loc.house_number || '',
    address: loc.address,
    additional_information: loc.additional_information || '',
  })
  modalOpen.value = true
}

async function saveLocation() {
  formError.value = ''
  fieldErrors.value = {}

  const validation = collectFieldErrors({
    city: validateTextLength(form.city, { required: true, min: 2, max: 255, label: 'City' }),
    sub_city: validateTextLength(form.sub_city, { required: true, min: 2, max: 255, label: 'Sub-city' }),
    woreda: validateTextLength(form.woreda, { required: false, max: 255, label: 'Woreda' }),
    house_number: validateTextLength(form.house_number, {
      required: false,
      max: 255,
      label: 'House / Suite #',
    }),
    address: validateTextLength(form.address, {
      required: true,
      min: 2,
      max: 255,
      multiline: true,
      label: 'Address',
    }),
    additional_information: validateTextLength(form.additional_information, {
      required: false,
      max: 255,
      multiline: true,
      label: 'Additional information',
    }),
  })
  if (!validation.valid) {
    formError.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  saving.value = true
  try {
    const payload = {
      city: sanitizeSingleLine(form.city),
      sub_city: sanitizeSingleLine(form.sub_city),
      woreda: sanitizeSingleLine(form.woreda) || null,
      house_number: sanitizeSingleLine(form.house_number) || null,
      address: sanitizeMultiLine(form.address),
      additional_information: sanitizeMultiLine(form.additional_information) || null,
    }

    if (isEdit.value) {
      await store.updateLocation(editingId.value, payload)
      toast.show('Service location updated.')
    } else {
      await store.createLocation(payload)
      toast.show('Service location added.')
    }
    modalOpen.value = false
  } catch (err) {
    fieldErrors.value = err.response?.data?.errors || {}
    formError.value = err.response?.data?.message || 'Unable to save service location.'
  } finally {
    saving.value = false
  }
}

async function removeLocation(loc) {
  try {
    await store.deleteLocation(loc.id)
    toast.show('Service location removed.')
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to remove location.', 'error')
  }
}
</script>

<template>
  <AppShell>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Service Locations</h2>
          <p class="mt-0.5 text-sm text-slate-600">
            Save your physical office or home addresses for onsite technician visits.
          </p>
        </div>

        <button
          type="button"
          class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
          @click="openAddModal"
        >
          + Add Location
        </button>
      </div>

      <LoadingSkeleton v-if="store.loading" variant="cards" :rows="4" />

      <div
        v-else-if="!store.locations.length"
        class="rounded-xl border border-slate-200 bg-white shadow-sm"
      >
        <EmptyState
          title="No saved service locations yet"
          description="Add a physical office or home address so technicians can schedule onsite visits."
          action-label="+ Add Location"
          @action="openAddModal"
        />
      </div>

      <div v-else class="grid gap-4 md:grid-cols-2">
        <div
          v-for="loc in store.locations"
          :key="loc.id"
          class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300"
        >
          <div>
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-sm font-bold text-slate-900">
                  {{ loc.city }}, {{ loc.sub_city }}
                </p>
                <p class="mt-0.5 font-mono text-xs text-slate-500">
                  <template v-if="loc.woreda">Woreda {{ loc.woreda }}</template>
                  <template v-if="loc.woreda && loc.house_number"> · </template>
                  <template v-if="loc.house_number">House #{{ loc.house_number }}</template>
                </p>
              </div>
              <span
                class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-[#2563EB]"
              >
                Onsite Ready
              </span>
            </div>

            <p class="mt-3 text-sm text-slate-700">{{ loc.address }}</p>
            <p v-if="loc.additional_information" class="mt-1.5 text-xs text-slate-500">
              {{ loc.additional_information }}
            </p>
          </div>

          <div class="mt-4 flex justify-end gap-2 border-t border-[#E2E8F0] pt-3">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
              @click="openEditModal(loc)"
            >
              Edit
            </button>
            <button
              type="button"
              class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50"
              @click="removeLocation(loc)"
            >
              Delete
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Add / Edit Location Modal -->
    <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-slate-900/45" @click="modalOpen = false" />
      <div
        class="relative z-10 w-full max-w-lg rounded-xl border border-[#E2E8F0] bg-white shadow-xl"
      >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
          <h3 class="text-base font-bold text-slate-900">
            {{ isEdit ? 'Edit Service Location' : 'Add Service Location' }}
          </h3>
          <button
            type="button"
            class="rounded-lg px-2 py-1 text-sm text-slate-400 hover:bg-slate-100"
            @click="modalOpen = false"
          >
            ✕
          </button>
        </div>

        <form class="space-y-4 p-6" novalidate @submit.prevent="saveLocation">
          <div
            v-if="formError"
            class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
          >
            {{ formError }}
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-medium text-slate-700">City *</label>
              <input
                v-model="form.city"
                type="text"
                required
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.city" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.city[0] }}
              </p>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700">Sub-City *</label>
              <input
                v-model="form.sub_city"
                type="text"
                required
                placeholder="Bole"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.sub_city" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.sub_city[0] }}
              </p>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700">Woreda</label>
              <input
                v-model="form.woreda"
                type="text"
                placeholder="03"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.woreda" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.woreda[0] }}
              </p>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700">House / Suite #</label>
              <input
                v-model="form.house_number"
                type="text"
                placeholder="B-412"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.house_number" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.house_number[0] }}
              </p>
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Street / Landmark Address *</label>
            <input
              v-model="form.address"
              type="text"
              required
              placeholder="Near Edna Mall, Bole Medhanialem"
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
            <p v-if="fieldErrors.address" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.address[0] }}
            </p>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700">Additional Information</label>
            <textarea
              v-model="form.additional_information"
              rows="2"
              placeholder="Floor, building gate instructions, or reception contact..."
              class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
            />
            <p v-if="fieldErrors.additional_information" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.additional_information[0] }}
            </p>
          </div>

          <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
            <button
              type="button"
              class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-xs font-medium text-slate-700"
              @click="modalOpen = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
              {{ saving ? 'Saving...' : isEdit ? 'Update Location' : 'Save Location' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>

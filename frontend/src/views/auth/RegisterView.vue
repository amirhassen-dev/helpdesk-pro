<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import PasswordInput from '@/components/PasswordInput.vue'
import PasswordRequirementsHint from '@/components/PasswordRequirementsHint.vue'
import { useAuthStore } from '@/stores/auth'
import {
  collectFieldErrors,
  normalizePhoneNumber,
  sanitizeEmail,
  sanitizeMultiLine,
  sanitizeSingleLine,
  validateEmail,
  validatePersonName,
  validatePhoneNumber,
  validateStrongPassword,
  validateTextLength,
} from '@/utils/validation'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  customer_type: 'individual',
  organization_name: '',
  organization_email: '',
  organization_phone: '',
  organization_address: '',
})

const errorMessage = ref('')
const fieldErrors = ref({})

async function submitRegister() {
  errorMessage.value = ''
  fieldErrors.value = {}

  const checks = {
    name: validatePersonName(form.name, 'Full name'),
    email: validateEmail(form.email, { required: true, label: 'Email' }),
    phone: validatePhoneNumber(form.phone, { required: true, label: 'Phone number' }),
    password: validateStrongPassword(form.password, {
      required: true,
      confirmation: form.password_confirmation,
      checkConfirmation: true,
    }),
  }

  if (form.customer_type === 'company') {
    checks.organization_name = validateTextLength(form.organization_name, {
      required: true,
      min: 2,
      max: 180,
      label: 'Company name',
    })
    checks.organization_email = validateEmail(form.organization_email, {
      required: false,
      label: 'Company email',
    })
    checks.organization_phone = validatePhoneNumber(form.organization_phone, {
      required: false,
      label: 'Company phone',
    })
    checks.organization_address = validateTextLength(form.organization_address, {
      required: false,
      max: 500,
      multiline: true,
      label: 'Company address',
    })
  }

  const validation = collectFieldErrors(checks)
  if (!validation.valid) {
    errorMessage.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  const payload = {
    name: sanitizeSingleLine(form.name),
    email: sanitizeEmail(form.email),
    phone: normalizePhoneNumber(form.phone),
    password: form.password,
    password_confirmation: form.password_confirmation,
    customer_type: form.customer_type,
  }

  if (form.customer_type === 'company') {
    payload.organization_name = sanitizeSingleLine(form.organization_name)
    payload.organization_email = sanitizeEmail(form.organization_email) || null
    payload.organization_phone = normalizePhoneNumber(form.organization_phone) || null
    payload.organization_address = sanitizeMultiLine(form.organization_address) || null
  }

  try {
    await auth.register(payload)
    router.push(auth.homeRoute)
  } catch (err) {
    const res = err.response
    errorMessage.value = res?.data?.message || 'Registration failed. Please check the form.'
    fieldErrors.value = res?.data?.errors || {}
  }
}
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center bg-[#F8FAFC] px-4 py-10">
    <div class="w-full max-w-[440px] space-y-6">
      <!-- Brand Header -->
      <div class="text-center">
        <div class="inline-flex items-center gap-2.5">
          <div
            class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              class="h-5 w-5"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
              />
            </svg>
          </div>
          <span class="text-xl font-bold tracking-tight text-slate-900">HelpDesk Pro</span>
        </div>
        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">
          Create your account
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          External Individual or Company Customer portal registration
        </p>
      </div>

      <!-- Registration Card -->
      <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        <div
          v-if="errorMessage"
          class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form class="space-y-4" novalidate @submit.prevent="submitRegister">
          <!-- Segmented Customer Type Toggle -->
          <div>
            <span class="block text-sm font-medium text-slate-700">Customer Type</span>
            <div class="mt-1.5 grid grid-cols-2 gap-1.5 rounded-lg bg-slate-100 p-1">
              <button
                type="button"
                class="rounded-md px-3 py-2 text-xs font-semibold transition"
                :class="
                  form.customer_type === 'individual'
                    ? 'bg-white text-blue-600 shadow-sm'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="form.customer_type = 'individual'"
              >
                Individual Customer
              </button>
              <button
                type="button"
                class="rounded-md px-3 py-2 text-xs font-semibold transition"
                :class="
                  form.customer_type === 'company'
                    ? 'bg-white text-blue-600 shadow-sm'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="form.customer_type = 'company'"
              >
                Company Customer
              </button>
            </div>
          </div>

          <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Full Name *</label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              required
              placeholder="Enter your full name"
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.name" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.name[0] }}
            </p>
          </div>

          <div>
            <label for="reg-email" class="block text-sm font-medium text-slate-700">Email *</label>
            <input
              id="reg-email"
              v-model="form.email"
              type="email"
              required
              placeholder="you@example.com"
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.email[0] }}
            </p>
          </div>

          <div>
            <label for="phone" class="block text-sm font-medium text-slate-700">
              Phone Number *
            </label>
            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              required
              placeholder="+251911223344"
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.phone" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.phone[0] }}
            </p>
          </div>

          <!-- Conditional Company / customer_organizations fields -->
          <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div
              v-if="form.customer_type === 'company'"
              class="space-y-3 rounded-xl border border-blue-200 bg-blue-50/50 p-4"
            >
              <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700">
                Company Details
              </p>

              <div>
                <label for="org-name" class="block text-xs font-medium text-slate-700">
                  Company Name *
                </label>
                <input
                  id="org-name"
                  v-model="form.organization_name"
                  type="text"
                  :required="form.customer_type === 'company'"
                  placeholder="Organization PLC"
                  class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                />
                <p v-if="fieldErrors.organization_name" class="mt-1 text-xs text-red-600">
                  {{ fieldErrors.organization_name[0] }}
                </p>
              </div>

              <div>
                <label for="org-address" class="block text-xs font-medium text-slate-700">
                  Company Address
                </label>
                <input
                  id="org-address"
                  v-model="form.organization_address"
                  type="text"
                  placeholder="Street address, city"
                  class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                />
                <p v-if="fieldErrors.organization_address" class="mt-1 text-xs text-red-600">
                  {{ fieldErrors.organization_address[0] }}
                </p>
              </div>

              <div class="grid gap-3 sm:grid-cols-2">
                <div>
                  <label for="org-email" class="block text-xs font-medium text-slate-700">
                    Company Email
                  </label>
                  <input
                    id="org-email"
                    v-model="form.organization_email"
                    type="email"
                    placeholder="info@company.com"
                    class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-blue-600 focus:outline-none"
                  />
                  <p v-if="fieldErrors.organization_email" class="mt-1 text-xs text-red-600">
                    {{ fieldErrors.organization_email[0] }}
                  </p>
                </div>

                <div>
                  <label for="org-phone" class="block text-xs font-medium text-slate-700">
                    Company Phone
                  </label>
                  <input
                    id="org-phone"
                    v-model="form.organization_phone"
                    type="tel"
                    placeholder="+251115500000"
                    class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-xs focus:border-blue-600 focus:outline-none"
                  />
                  <p v-if="fieldErrors.organization_phone" class="mt-1 text-xs text-red-600">
                    {{ fieldErrors.organization_phone[0] }}
                  </p>
                </div>
              </div>
            </div>
          </Transition>

          <div>
            <label for="reg-password" class="block text-sm font-medium text-slate-700">
              Password *
            </label>
            <PasswordInput
              id="reg-password"
              v-model="form.password"
              minlength="8"
              maxlength="64"
              autocomplete="new-password"
              placeholder="Min 8 chars, mixed case, number & symbol"
              class="mt-1.5"
            />
            <PasswordRequirementsHint :password="form.password" />
            <p v-if="fieldErrors.password" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.password[0] }}
            </p>
          </div>

          <div>
            <label for="reg-password-confirm" class="block text-sm font-medium text-slate-700">
              Confirm Password *
            </label>
            <PasswordInput
              id="reg-password-confirm"
              v-model="form.password_confirmation"
              minlength="8"
              autocomplete="new-password"
              placeholder="Repeat password"
              class="mt-1.5"
            />
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
          >
            {{ auth.loading ? 'Creating account...' : 'Create Customer Account' }}
          </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
          Already have an account?
          <RouterLink to="/login" class="font-semibold text-blue-600 hover:text-blue-700 hover:underline">
            Sign in
          </RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

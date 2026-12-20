<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import PasswordInput from '@/components/PasswordInput.vue'
import PasswordRequirementsHint from '@/components/PasswordRequirementsHint.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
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

const showCompanyContact = ref(false)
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
      label: 'Organization name',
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
    if (validation.errors.organization_email || validation.errors.organization_phone) {
      showCompanyContact.value = true
    }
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
    if (fieldErrors.value.organization_email || fieldErrors.value.organization_phone) {
      showCompanyContact.value = true
    }
  }
}
</script>

<template>
  <AuthLayout card-width="lg">
    <!-- Compact Header -->
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
      <h1 class="text-xl font-semibold tracking-tight text-slate-900">Create your account</h1>
      <p class="text-xs text-slate-600">
        Already have an account?
        <RouterLink to="/login" class="font-semibold text-blue-600 hover:text-blue-700 hover:underline">
          Sign in
        </RouterLink>
      </p>
    </div>

    <!-- Slim Account Type Segmented Toggle -->
    <div class="mb-4 grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1">
      <button
        type="button"
        class="h-8 rounded-md text-xs font-semibold transition"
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
        class="h-8 rounded-md text-xs font-semibold transition"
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

    <!-- Global Error Banner -->
    <div
      v-if="errorMessage"
      class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
      role="alert"
    >
      {{ errorMessage }}
    </div>

    <form class="space-y-3" novalidate @submit.prevent="submitRegister">
      <!-- Row 1: Full Name | Phone Number -->
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label for="name" class="mb-1 block text-xs font-medium text-slate-700">
            Full Name *
          </label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            autocomplete="name"
            placeholder="Enter your full name"
            class="h-10 w-full rounded-lg border border-slate-200 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
          />
          <p v-if="fieldErrors.name" class="mt-0.5 text-[11px] leading-tight text-red-600">
            {{ fieldErrors.name[0] }}
          </p>
        </div>

        <div>
          <label for="phone" class="mb-1 block text-xs font-medium text-slate-700">
            Phone Number *
          </label>
          <input
            id="phone"
            v-model="form.phone"
            type="tel"
            required
            autocomplete="tel"
            placeholder="+251 9... or 09..."
            class="h-10 w-full rounded-lg border border-slate-200 px-3 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
          />
          <p v-if="fieldErrors.phone" class="mt-0.5 text-[11px] leading-tight text-red-600">
            {{ fieldErrors.phone[0] }}
          </p>
        </div>
      </div>

      <!-- Row 2: Email Address (Full Width) -->
      <div>
        <label for="reg-email" class="mb-1 block text-xs font-medium text-slate-700">
          Email Address *
        </label>
        <input
          id="reg-email"
          v-model="form.email"
          type="email"
          required
          autocomplete="email"
          placeholder="you@example.com"
          class="h-10 w-full rounded-lg border border-slate-200 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        />
        <p v-if="fieldErrors.email" class="mt-0.5 text-[11px] leading-tight text-red-600">
          {{ fieldErrors.email[0] }}
        </p>
      </div>

      <!-- Row 3: Conditional Company Fields -->
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-1"
      >
        <div v-if="form.customer_type === 'company'" class="space-y-2.5">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label for="org-name" class="mb-1 block text-xs font-medium text-slate-700">
                Organization Name *
              </label>
              <input
                id="org-name"
                v-model="form.organization_name"
                type="text"
                :required="form.customer_type === 'company'"
                placeholder="Organization PLC"
                class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
              />
              <p
                v-if="fieldErrors.organization_name"
                class="mt-0.5 text-[11px] leading-tight text-red-600"
              >
                {{ fieldErrors.organization_name[0] }}
              </p>
            </div>

            <div>
              <label for="org-address" class="mb-1 block text-xs font-medium text-slate-700">
                Company Address
              </label>
              <input
                id="org-address"
                v-model="form.organization_address"
                type="text"
                placeholder="Street address, city"
                class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
              />
              <p
                v-if="fieldErrors.organization_address"
                class="mt-0.5 text-[11px] leading-tight text-red-600"
              >
                {{ fieldErrors.organization_address[0] }}
              </p>
            </div>
          </div>

          <div v-if="showCompanyContact" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label for="org-email" class="mb-1 block text-xs font-medium text-slate-700">
                Company Email (Optional)
              </label>
              <input
                id="org-email"
                v-model="form.organization_email"
                type="email"
                placeholder="info@company.com"
                class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
              />
              <p
                v-if="fieldErrors.organization_email"
                class="mt-0.5 text-[11px] leading-tight text-red-600"
              >
                {{ fieldErrors.organization_email[0] }}
              </p>
            </div>

            <div>
              <label for="org-phone" class="mb-1 block text-xs font-medium text-slate-700">
                Company Phone (Optional)
              </label>
              <input
                id="org-phone"
                v-model="form.organization_phone"
                type="tel"
                placeholder="+251115500000"
                class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
              />
              <p
                v-if="fieldErrors.organization_phone"
                class="mt-0.5 text-[11px] leading-tight text-red-600"
              >
                {{ fieldErrors.organization_phone[0] }}
              </p>
            </div>
          </div>

          <button
            type="button"
            class="text-[11px] font-medium text-blue-600 hover:text-blue-700 hover:underline"
            @click="showCompanyContact = !showCompanyContact"
          >
            {{
              showCompanyContact
                ? 'Hide separate company email & phone'
                : '+ Add separate company email / phone (optional)'
            }}
          </button>
        </div>
      </Transition>

      <!-- Row 4: Password | Confirm Password -->
      <div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label for="reg-password" class="mb-1 block text-xs font-medium text-slate-700">
              Password *
            </label>
            <PasswordInput
              id="reg-password"
              v-model="form.password"
              minlength="8"
              maxlength="64"
              autocomplete="new-password"
              placeholder="Create password"
            />
          </div>

          <div>
            <label for="reg-password-confirm" class="mb-1 block text-xs font-medium text-slate-700">
              Confirm Password *
            </label>
            <PasswordInput
              id="reg-password-confirm"
              v-model="form.password_confirmation"
              minlength="8"
              maxlength="64"
              autocomplete="new-password"
              placeholder="Repeat password"
            />
          </div>
        </div>

        <!-- Single-Row Password Strength Bar & Pills -->
        <PasswordRequirementsHint :password="form.password" />

        <p v-if="fieldErrors.password" class="mt-0.5 text-[11px] leading-tight text-red-600">
          {{ fieldErrors.password[0] }}
        </p>
      </div>

      <!-- Submit -->
      <button
        type="submit"
        :disabled="auth.loading"
        class="mt-4 flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
      >
        <svg
          v-if="auth.loading"
          class="h-4 w-4 animate-spin text-white"
          xmlns="http://www.w3.org/2000/svg"
          fill="none"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <circle
            class="opacity-25"
            cx="12"
            cy="12"
            r="10"
            stroke="currentColor"
            stroke-width="4"
          />
          <path
            class="opacity-75"
            fill="currentColor"
            d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"
          />
        </svg>
        <span>{{ auth.loading ? 'Creating account...' : 'Create Customer Account' }}</span>
      </button>
    </form>
  </AuthLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import PasswordInput from '@/components/PasswordInput.vue'
import PasswordRequirementsHint from '@/components/PasswordRequirementsHint.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useAuthStore } from '@/stores/auth'
import {
  collectFieldErrors,
  sanitizeEmail,
  validateEmail,
  validateStrongPassword,
} from '@/utils/validation'

const auth = useAuthStore()
const route = useRoute()

const token = computed(() => String(route.query.token || ''))
const email = computed(() => String(route.query.email || ''))
const hasValidQuery = computed(() => Boolean(token.value && email.value))

const form = reactive({
  password: '',
  password_confirmation: '',
})

const successMessage = ref('')
const errorMessage = ref('')
const fieldErrors = ref({})

async function submitResetPassword() {
  successMessage.value = ''
  errorMessage.value = ''
  fieldErrors.value = {}

  if (!hasValidQuery.value) {
    errorMessage.value = 'Invalid or incomplete password reset link. Please request a new one.'
    return
  }

  const validation = collectFieldErrors({
    email: validateEmail(email.value, { required: true, label: 'Account email' }),
    password: validateStrongPassword(form.password, {
      required: true,
      confirmation: form.password_confirmation,
      checkConfirmation: true,
    }),
  })
  if (!validation.valid) {
    errorMessage.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  try {
    const data = await auth.resetPassword({
      token: token.value.trim(),
      email: sanitizeEmail(email.value),
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    successMessage.value =
      data.message || 'Password has been reset successfully. You may now sign in.'
    form.password = ''
    form.password_confirmation = ''
  } catch (err) {
    const res = err.response
    if (res?.status === 429) {
      errorMessage.value = 'Too many attempts. Please wait a minute before trying again.'
    } else {
      errorMessage.value =
        res?.data?.message || 'Unable to reset password. The link may be invalid or expired.'
      fieldErrors.value = res?.data?.errors || {}
    }
  }
}
</script>

<template>
  <AuthLayout card-width="md">
    <div class="mb-5">
      <h1 class="text-xl font-semibold tracking-tight text-slate-900">Reset Password</h1>
      <p class="mt-1 text-xs text-slate-600">
        Choose a new password for your HelpDesk Pro account
      </p>
    </div>

    <div
      v-if="!hasValidQuery && !successMessage"
      class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-800"
      role="alert"
    >
      Reset token or email is missing from the URL.
      <RouterLink to="/forgot-password" class="font-semibold underline">
        Request a new reset link
      </RouterLink>
      .
    </div>

    <div
      v-if="successMessage"
      class="space-y-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800"
      role="status"
    >
      <p class="font-medium">{{ successMessage }}</p>
      <RouterLink
        to="/login"
        class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-blue-600 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700"
      >
        Go to Sign In
      </RouterLink>
    </div>

    <template v-else>
      <div
        v-if="errorMessage"
        class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
        role="alert"
      >
        {{ errorMessage }}
      </div>

      <form class="space-y-3" novalidate @submit.prevent="submitResetPassword">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Account Email</label>
          <input
            :value="email"
            type="email"
            readonly
            class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 font-mono text-xs text-slate-600"
          />
          <p v-if="fieldErrors.email" class="mt-0.5 text-[11px] leading-tight text-red-600">
            {{ fieldErrors.email[0] }}
          </p>
        </div>

        <div>
          <label for="new-password" class="mb-1 block text-xs font-medium text-slate-700">
            New Password
          </label>
          <PasswordInput
            id="new-password"
            v-model="form.password"
            minlength="8"
            maxlength="64"
            autocomplete="new-password"
            placeholder="Create new password"
          />
          <PasswordRequirementsHint :password="form.password" />
          <p v-if="fieldErrors.password" class="mt-0.5 text-[11px] leading-tight text-red-600">
            {{ fieldErrors.password[0] }}
          </p>
        </div>

        <div>
          <label for="confirm-password" class="mb-1 block text-xs font-medium text-slate-700">
            Confirm New Password
          </label>
          <PasswordInput
            id="confirm-password"
            v-model="form.password_confirmation"
            minlength="8"
            maxlength="64"
            autocomplete="new-password"
            placeholder="Repeat new password"
          />
        </div>

        <button
          type="submit"
          :disabled="auth.loading || !hasValidQuery"
          class="mt-1 flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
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
          <span>{{ auth.loading ? 'Resetting password...' : 'Reset Password' }}</span>
        </button>
      </form>
    </template>

    <p v-if="!successMessage" class="mt-5 text-center text-xs text-slate-600">
      <RouterLink
        to="/login"
        class="font-semibold text-blue-600 hover:text-blue-700 hover:underline"
      >
        ← Back to Sign In
      </RouterLink>
    </p>
  </AuthLayout>
</template>

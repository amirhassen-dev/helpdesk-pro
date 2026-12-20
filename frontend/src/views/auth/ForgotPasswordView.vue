<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { collectFieldErrors, sanitizeEmail, validateEmail } from '@/utils/validation'

const auth = useAuthStore()

const email = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const fieldErrors = ref({})

async function submitForgotPassword() {
  successMessage.value = ''
  errorMessage.value = ''
  fieldErrors.value = {}

  const cleanedEmail = sanitizeEmail(email.value)
  const validation = collectFieldErrors({
    email: validateEmail(cleanedEmail, { required: true, label: 'Email' }),
  })
  if (!validation.valid) {
    errorMessage.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  try {
    const data = await auth.forgotPassword(cleanedEmail)
    successMessage.value =
      data.message ||
      'If an account matching that email exists, a password reset link has been sent.'
  } catch (err) {
    const res = err.response
    if (res?.status === 429) {
      errorMessage.value = 'Too many reset attempts. Please wait a minute before trying again.'
    } else {
      errorMessage.value = res?.data?.message || 'Unable to process request. Please try again.'
      fieldErrors.value = res?.data?.errors || {}
    }
  }
}
</script>

<template>
  <AuthLayout card-width="md">
    <div class="mb-5">
      <h1 class="text-xl font-semibold tracking-tight text-slate-900">Forgot Password</h1>
      <p class="mt-1 text-xs text-slate-600">
        Enter your email to receive a secure password reset link
      </p>
    </div>

    <div
      v-if="successMessage"
      class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-xs text-emerald-800"
      role="status"
    >
      {{ successMessage }}
    </div>

    <div
      v-if="errorMessage"
      class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
      role="alert"
    >
      {{ errorMessage }}
    </div>

    <form class="space-y-3.5" novalidate @submit.prevent="submitForgotPassword">
      <div>
        <label for="forgot-email" class="mb-1 block text-xs font-medium text-slate-700">
          Email Address
        </label>
        <input
          id="forgot-email"
          v-model="email"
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

      <button
        type="submit"
        :disabled="auth.loading"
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
        <span>{{ auth.loading ? 'Sending...' : 'Send Reset Link' }}</span>
      </button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-600">
      <RouterLink
        to="/login"
        class="font-semibold text-blue-600 hover:text-blue-700 hover:underline"
      >
        ← Back to Sign In
      </RouterLink>
    </p>
  </AuthLayout>
</template>

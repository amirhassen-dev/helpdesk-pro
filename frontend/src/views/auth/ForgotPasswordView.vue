<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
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
  <div class="flex min-h-screen flex-col items-center justify-center bg-[#F8FAFC] px-4 py-10">
    <div class="w-full max-w-[440px] space-y-6">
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
        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Forgot Password</h1>
        <p class="mt-1 text-sm text-slate-600">
          Enter your email to receive a secure password reset link
        </p>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        <div
          v-if="successMessage"
          class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm text-emerald-800"
        >
          {{ successMessage }}
        </div>

        <div
          v-if="errorMessage"
          class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form class="space-y-4" novalidate @submit.prevent="submitForgotPassword">
          <div>
            <label for="forgot-email" class="block text-sm font-medium text-slate-700">
              Email Address
            </label>
            <input
              id="forgot-email"
              v-model="email"
              type="email"
              required
              autocomplete="email"
              placeholder="you@example.com"
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.email[0] }}
            </p>
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
          >
            {{ auth.loading ? 'Sending...' : 'Send Reset Link' }}
          </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
          <RouterLink to="/login" class="font-semibold text-blue-600 hover:text-blue-700 hover:underline">
            ← Back to Sign In
          </RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

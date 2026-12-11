<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const email = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const fieldErrors = ref({})

async function submitForgotPassword() {
  successMessage.value = ''
  errorMessage.value = ''
  fieldErrors.value = {}

  try {
    const data = await auth.forgotPassword(email.value)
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
  <div class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 py-10">
    <div class="w-full max-w-md space-y-6">
      <div class="text-center">
        <div
          class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-[#2563EB] font-mono text-base font-bold text-white shadow-xs"
        >
          IT
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Forgot Password</h1>
        <p class="mt-1 text-sm text-slate-600">
          Enter your email address and we will send you a password reset link.
        </p>
      </div>

      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xs">
        <div
          v-if="successMessage"
          class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800"
        >
          {{ successMessage }}
        </div>

        <div
          v-if="errorMessage"
          class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitForgotPassword">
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
              class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.email[0] }}
            </p>
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-lg bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
          >
            {{ auth.loading ? 'Sending...' : 'Send Reset Link' }}
          </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
          Remembered your password?
          <RouterLink to="/login" class="font-semibold text-[#2563EB] hover:underline">
            Back to Sign In
          </RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

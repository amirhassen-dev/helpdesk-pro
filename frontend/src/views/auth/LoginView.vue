<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import PasswordInput from '@/components/PasswordInput.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { collectFieldErrors, sanitizeEmail, validateEmail } from '@/utils/validation'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
  remember: false,
})

const errorMessage = ref('')
const fieldErrors = ref({})

const isIdleTimeout = computed(() => route.query.reason === 'idle_timeout')
const isResetSuccess = computed(() => route.query.reset === 'success')

onMounted(() => {
  const rememberedEmail = localStorage.getItem('helpdesk_remembered_email')
  if (rememberedEmail) {
    form.email = rememberedEmail
    form.remember = true
  }
})

async function submitLogin() {
  errorMessage.value = ''
  fieldErrors.value = {}

  const cleanedEmail = sanitizeEmail(form.email)
  const validation = collectFieldErrors({
    email: validateEmail(cleanedEmail, { required: true, label: 'Email' }),
    password: form.password ? null : 'Password is required.',
  })
  if (!validation.valid) {
    errorMessage.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  try {
    if (form.remember) {
      localStorage.setItem('helpdesk_remembered_email', cleanedEmail)
    } else {
      localStorage.removeItem('helpdesk_remembered_email')
    }
    await auth.login({ email: cleanedEmail, password: form.password })
    router.push(auth.homeRoute)
  } catch (err) {
    const res = err.response
    errorMessage.value = res?.data?.message || 'Unable to sign in. Please verify your details.'
    fieldErrors.value = res?.data?.errors || {}
  }
}
</script>

<template>
  <AuthLayout card-width="md">
    <div class="mb-5">
      <h1 class="text-xl font-semibold tracking-tight text-slate-900">Welcome back</h1>
      <p class="mt-1 text-xs text-slate-600">Sign in to your support &amp; billing workspace</p>
    </div>

    <!-- Password Reset Success Banner -->
    <div
      v-if="isResetSuccess && !errorMessage"
      class="mb-4 flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-xs font-medium text-emerald-800"
      role="status"
    >
      <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"
        aria-hidden="true"
      >
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
        <polyline points="22 4 12 14.01 9 11.01" />
      </svg>
      <span>Password reset successful. Sign in with your new password.</span>
    </div>

    <!-- Idle Timeout Banner -->
    <div
      v-if="isIdleTimeout && !errorMessage && !isResetSuccess"
      class="mb-4 flex items-start gap-2.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs font-medium text-amber-900"
      role="alert"
    >
      <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
        aria-hidden="true"
      >
        <circle cx="12" cy="12" r="10" />
        <polyline points="12 6 12 12 16 14" />
      </svg>
      <span>You were automatically signed out after 5 minutes of inactivity.</span>
    </div>

    <div
      v-if="errorMessage"
      class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
      role="alert"
    >
      {{ errorMessage }}
    </div>

    <form class="space-y-3.5" novalidate @submit.prevent="submitLogin">
      <div>
        <label for="email" class="mb-1 block text-xs font-medium text-slate-700">
          Email Address
        </label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          required
          autocomplete="email"
          placeholder="name@company.com"
          class="h-10 w-full rounded-lg border border-slate-200 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        />
        <p v-if="fieldErrors.email" class="mt-0.5 text-[11px] leading-tight text-red-600">
          {{ fieldErrors.email[0] }}
        </p>
      </div>

      <div>
        <label for="password" class="mb-1 block text-xs font-medium text-slate-700">Password</label>
        <PasswordInput
          id="password"
          v-model="form.password"
          autocomplete="current-password"
          placeholder="Enter your password"
        />
        <p v-if="fieldErrors.password" class="mt-0.5 text-[11px] leading-tight text-red-600">
          {{ fieldErrors.password[0] }}
        </p>
      </div>

      <div class="flex items-center justify-between pt-0.5">
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
          <input
            v-model="form.remember"
            type="checkbox"
            class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
          />
          Remember me
        </label>
        <RouterLink
          to="/forgot-password"
          class="text-xs font-medium text-blue-600 hover:text-blue-700 hover:underline"
        >
          Forgot password?
        </RouterLink>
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
        <span>{{ auth.loading ? 'Signing in...' : 'Sign In' }}</span>
      </button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-600">
      Don't have an account?
      <RouterLink
        to="/register"
        class="font-semibold text-blue-600 hover:text-blue-700 hover:underline"
      >
        Create one
      </RouterLink>
    </p>
  </AuthLayout>
</template>

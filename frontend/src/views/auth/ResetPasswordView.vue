<script setup>
import { computed, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import PasswordInput from '@/components/PasswordInput.vue'
import PasswordRequirementsHint from '@/components/PasswordRequirementsHint.vue'
import { useAuthStore } from '@/stores/auth'
import { collectFieldErrors, sanitizeEmail, validateEmail, validateStrongPassword } from '@/utils/validation'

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
      errorMessage.value = res?.data?.message || 'Unable to reset password. The link may be invalid or expired.'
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
        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Reset Password</h1>
        <p class="mt-1 text-sm text-slate-600">
          Choose a new password for your HelpDesk Pro account
        </p>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        <div
          v-if="!hasValidQuery && !successMessage"
          class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm text-amber-800"
        >
          Reset token or email is missing from the URL.
          <RouterLink to="/forgot-password" class="font-semibold underline">
            Request a new reset link
          </RouterLink>
          .
        </div>

        <div
          v-if="successMessage"
          class="space-y-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
        >
          <p class="font-medium">{{ successMessage }}</p>
          <RouterLink
            to="/login"
            class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
          >
            Go to Sign In
          </RouterLink>
        </div>

        <template v-else>
          <div
            v-if="errorMessage"
            class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
          >
            {{ errorMessage }}
          </div>

          <form class="space-y-4" novalidate @submit.prevent="submitResetPassword">
            <div>
              <label class="block text-sm font-medium text-slate-700">Account Email</label>
              <input
                :value="email"
                type="email"
                readonly
                class="mt-1.5 w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 font-mono text-xs text-slate-600"
              />
              <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.email[0] }}
              </p>
            </div>

            <div>
              <label for="new-password" class="block text-sm font-medium text-slate-700">
                New Password
              </label>
              <PasswordInput
                id="new-password"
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
              <label for="confirm-password" class="block text-sm font-medium text-slate-700">
                Confirm New Password
              </label>
              <PasswordInput
                id="confirm-password"
                v-model="form.password_confirmation"
                minlength="8"
                autocomplete="new-password"
                placeholder="Repeat new password"
                class="mt-1.5"
              />
            </div>

            <button
              type="submit"
              :disabled="auth.loading || !hasValidQuery"
              class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
            >
              {{ auth.loading ? 'Resetting password...' : 'Reset Password' }}
            </button>
          </form>
        </template>

        <p v-if="!successMessage" class="mt-6 text-center text-sm text-slate-600">
          <RouterLink to="/login" class="font-semibold text-blue-600 hover:text-blue-700 hover:underline">
            ← Back to Sign In
          </RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

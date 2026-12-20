<script setup>
import { computed, nextTick, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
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
const router = useRouter()

const step = ref(1)
const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const otpDigits = ref(['', '', '', '', '', ''])
const otpInputRefs = ref([])

const passwordForm = reactive({
  password: '',
  password_confirmation: '',
})

const infoMessage = ref('')
const errorMessage = ref('')
const fieldErrors = ref({})

const otpCode = computed(() => otpDigits.value.join(''))
const isOtpComplete = computed(() => /^\d{6}$/.test(otpCode.value))

const steps = [
  { id: 1, label: 'Email' },
  { id: 2, label: 'Verify OTP' },
  { id: 3, label: 'New Password' },
]

function setOtpInputRef(el, index) {
  if (el) {
    otpInputRefs.value[index] = el
  }
}

function focusOtpBox(index) {
  nextTick(() => {
    otpInputRefs.value[index]?.focus()
    otpInputRefs.value[index]?.select?.()
  })
}

function resetOtpBoxes() {
  otpDigits.value = ['', '', '', '', '', '']
}

function clearMessages() {
  infoMessage.value = ''
  errorMessage.value = ''
  fieldErrors.value = {}
}

function handleOtpInput(index, event) {
  const raw = String(event.target.value || '')
  const digitsOnly = raw.replace(/\D/g, '')

  if (!digitsOnly) {
    otpDigits.value[index] = ''
    return
  }

  // Handle fast multi-digit typing / mobile autofill gracefully.
  if (digitsOnly.length > 1) {
    fillOtpFromString(digitsOnly, index)
    return
  }

  otpDigits.value[index] = digitsOnly
  event.target.value = digitsOnly

  if (index < 5) {
    focusOtpBox(index + 1)
  }
}

function handleOtpKeydown(index, event) {
  if (event.key === 'Backspace') {
    if (otpDigits.value[index]) {
      otpDigits.value[index] = ''
      event.preventDefault()
    } else if (index > 0) {
      otpDigits.value[index - 1] = ''
      focusOtpBox(index - 1)
      event.preventDefault()
    }
  } else if (event.key === 'ArrowLeft' && index > 0) {
    focusOtpBox(index - 1)
    event.preventDefault()
  } else if (event.key === 'ArrowRight' && index < 5) {
    focusOtpBox(index + 1)
    event.preventDefault()
  }
}

function fillOtpFromString(rawText, startIndex = 0) {
  const digits = String(rawText || '').replace(/\D/g, '').slice(0, 6)
  if (!digits) return

  const next = [...otpDigits.value]
  let cursor = digits.length === 6 ? 0 : startIndex

  for (const ch of digits) {
    if (cursor > 5) break
    next[cursor] = ch
    cursor += 1
  }

  otpDigits.value = next
  focusOtpBox(Math.min(cursor, 5))
}

function handleOtpPaste(index, event) {
  const pasted = event.clipboardData?.getData('text') || ''
  if (!pasted) return
  event.preventDefault()
  fillOtpFromString(pasted, index)
}

async function requestOtp({ isResend = false } = {}) {
  clearMessages()

  const cleanedEmail = sanitizeEmail(email.value)
  const validation = collectFieldErrors({
    email: validateEmail(cleanedEmail, { required: true, label: 'Email' }),
  })
  if (!validation.valid) {
    errorMessage.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  email.value = cleanedEmail

  try {
    await auth.forgotPassword(cleanedEmail)
    resetOtpBoxes()
    step.value = 2
    infoMessage.value = isResend
      ? 'A fresh 6-digit verification code has been generated for your account.'
      : 'A 6-digit verification code has been generated for your account.'
    focusOtpBox(0)
  } catch (err) {
    const res = err.response
    if (res?.status === 429) {
      errorMessage.value = 'Too many attempts. Please wait a minute before trying again.'
    } else {
      errorMessage.value = res?.data?.message || 'Unable to send reset code. Please try again.'
      fieldErrors.value = res?.data?.errors || {}
    }
  }
}

async function handleVerifyOtp() {
  clearMessages()

  if (!isOtpComplete.value) {
    errorMessage.value = 'Please enter the complete 6-digit verification code.'
    return
  }

  try {
    await auth.verifyOtp({
      email: sanitizeEmail(email.value),
      otp: otpCode.value,
    })
    step.value = 3
    infoMessage.value = 'Code verified. Choose a strong new password below.'
  } catch (err) {
    const res = err.response
    if (res?.status === 429) {
      errorMessage.value = 'Too many verification attempts. Please wait a minute and try again.'
    } else {
      errorMessage.value =
        res?.data?.errors?.otp?.[0] ||
        res?.data?.message ||
        'Invalid or expired reset code. Please try again.'
    }
  }
}

async function handleResetPassword() {
  clearMessages()

  const validation = collectFieldErrors({
    password: validateStrongPassword(passwordForm.password, {
      required: true,
      confirmation: passwordForm.password_confirmation,
      checkConfirmation: true,
    }),
  })
  if (!validation.valid) {
    errorMessage.value = 'Please correct the highlighted errors.'
    fieldErrors.value = validation.errors
    return
  }

  try {
    await auth.resetPassword({
      email: sanitizeEmail(email.value),
      otp: otpCode.value,
      password: passwordForm.password,
      password_confirmation: passwordForm.password_confirmation,
    })
    router.push({ name: 'login', query: { reset: 'success' } })
  } catch (err) {
    const res = err.response
    if (res?.status === 429) {
      errorMessage.value = 'Too many attempts. Please wait a minute before trying again.'
      return
    }
    const otpError = res?.data?.errors?.otp?.[0]
    if (otpError) {
      step.value = 2
      resetOtpBoxes()
      errorMessage.value = otpError
      focusOtpBox(0)
      return
    }
    errorMessage.value =
      res?.data?.message || 'Unable to reset password. Please review your details.'
    fieldErrors.value = res?.data?.errors || {}
  }
}

function goBackToEmail() {
  clearMessages()
  resetOtpBoxes()
  passwordForm.password = ''
  passwordForm.password_confirmation = ''
  step.value = 1
}
</script>

<template>
  <AuthLayout card-width="md">
    <!-- Header -->
    <div class="mb-4">
      <h1 class="text-xl font-semibold tracking-tight text-slate-900">Reset your password</h1>
      <p class="mt-0.5 text-xs text-slate-600">
        Verify your identity with a 6-digit one-time code
      </p>
    </div>

    <!-- Compact 3-Step Pill Indicator -->
    <ol class="mb-4 grid grid-cols-3 gap-1.5" aria-label="Password reset steps">
      <li
        v-for="item in steps"
        :key="item.id"
        class="flex items-center justify-center gap-1 rounded-full border px-2 py-1 text-[11px] font-medium transition"
        :class="
          step === item.id
            ? 'border-blue-200 bg-blue-50 text-blue-700'
            : step > item.id
              ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
              : 'border-slate-200 bg-slate-50 text-slate-500'
        "
      >
        <span class="font-semibold">{{ step > item.id ? '✓' : `${item.id}.` }}</span>
        <span class="truncate">{{ item.label }}</span>
      </li>
    </ol>

    <!-- Info Banner -->
    <div
      v-if="infoMessage"
      class="mb-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-800"
      role="status"
    >
      {{ infoMessage }}
    </div>

    <!-- Error Banner -->
    <div
      v-if="errorMessage"
      class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
      role="alert"
    >
      {{ errorMessage }}
    </div>

    <!-- Step 1: Request 6-Digit OTP -->
    <form
      v-if="step === 1"
      class="space-y-3.5"
      novalidate
      @submit.prevent="requestOtp({ isResend: false })"
    >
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
        class="flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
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
        <span>{{ auth.loading ? 'Sending code...' : 'Send Reset Code' }}</span>
      </button>
    </form>

    <!-- Step 2: Verify 6-Digit OTP -->
    <form
      v-else-if="step === 2"
      class="space-y-4"
      novalidate
      @submit.prevent="handleVerifyOtp"
    >
      <div>
        <div class="mb-2 flex items-center justify-between gap-2 text-xs">
          <span class="text-slate-600">
            Code sent to <strong class="font-mono text-slate-900">{{ email }}</strong>
          </span>
          <button
            type="button"
            class="shrink-0 font-medium text-blue-600 hover:text-blue-700 hover:underline"
            @click="goBackToEmail"
          >
            Change Email
          </button>
        </div>

        <div class="grid grid-cols-6 gap-2" aria-label="6-digit verification code">
          <input
            v-for="(_, index) in 6"
            :key="index"
            :ref="(el) => setOtpInputRef(el, index)"
            :value="otpDigits[index]"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            maxlength="6"
            :aria-label="`Digit ${index + 1}`"
            class="h-11 w-full rounded-lg border border-slate-200 bg-white text-center font-mono text-lg font-semibold text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            @input="handleOtpInput(index, $event)"
            @keydown="handleOtpKeydown(index, $event)"
            @paste="handleOtpPaste(index, $event)"
          />
        </div>
        <p class="mt-1.5 text-[11px] text-slate-500">
          Enter or paste the 6-digit code. Expires in 10 minutes.
        </p>
      </div>

      <button
        type="submit"
        :disabled="auth.loading || !isOtpComplete"
        class="flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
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
        <span>{{ auth.loading ? 'Verifying...' : 'Verify Code' }}</span>
      </button>

      <div class="flex items-center justify-between text-xs">
        <button
          type="button"
          :disabled="auth.loading"
          class="font-medium text-blue-600 hover:text-blue-700 hover:underline disabled:opacity-50"
          @click="requestOtp({ isResend: true })"
        >
          Resend Code
        </button>
        <button
          type="button"
          class="text-slate-600 hover:text-slate-900 hover:underline"
          @click="goBackToEmail"
        >
          ← Back
        </button>
      </div>
    </form>

    <!-- Step 3: Set New Password -->
    <form
      v-else
      class="space-y-3"
      novalidate
      @submit.prevent="handleResetPassword"
    >
      <div>
        <label for="new-password" class="mb-1 block text-xs font-medium text-slate-700">
          New Password
        </label>
        <PasswordInput
          id="new-password"
          v-model="passwordForm.password"
          minlength="8"
          maxlength="64"
          autocomplete="new-password"
          placeholder="Create new password"
        />
      </div>

      <div>
        <label for="confirm-password" class="mb-1 block text-xs font-medium text-slate-700">
          Confirm Password
        </label>
        <PasswordInput
          id="confirm-password"
          v-model="passwordForm.password_confirmation"
          minlength="8"
          maxlength="64"
          autocomplete="new-password"
          placeholder="Repeat new password"
        />
        <PasswordRequirementsHint :password="passwordForm.password" />
        <p v-if="fieldErrors.password" class="mt-0.5 text-[11px] leading-tight text-red-600">
          {{ fieldErrors.password[0] }}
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
        <span>{{ auth.loading ? 'Resetting password...' : 'Reset Password' }}</span>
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

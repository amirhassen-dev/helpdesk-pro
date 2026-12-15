<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import PasswordInput from '@/components/PasswordInput.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
  remember: false,
})

const errorMessage = ref('')
const fieldErrors = ref({})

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
  try {
    if (form.remember) {
      localStorage.setItem('helpdesk_remembered_email', form.email)
    } else {
      localStorage.removeItem('helpdesk_remembered_email')
    }
    await auth.login({ email: form.email, password: form.password })
    router.push(auth.homeRoute)
  } catch (err) {
    const res = err.response
    errorMessage.value = res?.data?.message || 'Unable to sign in. Please verify your details.'
    fieldErrors.value = res?.data?.errors || {}
  }
}

function fillDemoAccount(email) {
  form.email = email
  form.password = 'password'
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
        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-600">
          Sign in to your support &amp; billing workspace
        </p>
      </div>

      <!-- Auth Card -->
      <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        <div
          v-if="errorMessage"
          class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitLogin">
          <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email Address</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="name@company.com"
              class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.email[0] }}
            </p>
          </div>

          <div>
            <div class="flex items-center justify-between">
              <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
              <RouterLink
                to="/forgot-password"
                class="text-xs font-medium text-blue-600 hover:text-blue-700 hover:underline"
              >
                Forgot password?
              </RouterLink>
            </div>
            <PasswordInput
              id="password"
              v-model="form.password"
              autocomplete="current-password"
              placeholder="Enter your password"
              class="mt-1.5"
            />
            <p v-if="fieldErrors.password" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.password[0] }}
            </p>
          </div>

          <div class="flex items-center justify-between pt-0.5">
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
              <input
                v-model="form.remember"
                type="checkbox"
                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
              />
              Remember my email
            </label>
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
          >
            {{ auth.loading ? 'Signing in...' : 'Sign In' }}
          </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
          New external customer?
          <RouterLink to="/register" class="font-semibold text-blue-600 hover:text-blue-700 hover:underline">
            Create an account
          </RouterLink>
        </p>
      </div>

      <!-- Seeded Demo Switcher -->
      <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-slate-500">
          Demo Accounts · Password: password
        </p>
        <div class="mt-2.5 grid grid-cols-2 gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-left text-xs font-medium text-slate-700 transition hover:border-blue-200 hover:bg-blue-50/60"
            @click="fillDemoAccount('admin@helpdesk.local')"
          >
            Admin
          </button>
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-left text-xs font-medium text-slate-700 transition hover:border-blue-200 hover:bg-blue-50/60"
            @click="fillDemoAccount('dawit.net@helpdesk.local')"
          >
            Agent (Network)
          </button>
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-left text-xs font-medium text-slate-700 transition hover:border-blue-200 hover:bg-blue-50/60"
            @click="fillDemoAccount('individual@customer.local')"
          >
            Customer (Individual)
          </button>
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-left text-xs font-medium text-slate-700 transition hover:border-blue-200 hover:bg-blue-50/60"
            @click="fillDemoAccount('company@abyssinia.local')"
          >
            Customer (Company)
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

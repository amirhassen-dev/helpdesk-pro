<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})

const errorMessage = ref('')
const fieldErrors = ref({})

async function submitLogin() {
  errorMessage.value = ''
  fieldErrors.value = {}
  try {
    await auth.login({ ...form })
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
  <div class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 py-10">
    <div class="w-full max-w-md space-y-6">
      <div class="text-center">
        <div
          class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-[#2563EB] font-mono text-base font-bold text-white shadow-xs"
        >
          IT
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
          Sign in to IT Helpdesk
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          Unified Customer Support &amp; Payment Management
        </p>
      </div>

      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xs">
        <div
          v-if="errorMessage"
          class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitLogin">
          <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="name@company.com"
              class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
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
                class="text-xs font-medium text-[#2563EB] hover:underline"
              >
                Forgot password?
              </RouterLink>
            </div>
            <input
              id="password"
              v-model="form.password"
              type="password"
              required
              autocomplete="current-password"
              placeholder="Enter your password"
              class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.password" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.password[0] }}
            </p>
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-lg bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
          >
            {{ auth.loading ? 'Signing in...' : 'Sign In' }}
          </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
          New external customer?
          <RouterLink to="/register" class="font-semibold text-[#2563EB] hover:underline">
            Create an account
          </RouterLink>
        </p>
      </div>

      <!-- Quick Demo Credentials Helper -->
      <div class="rounded-xl border border-[#E2E8F0] bg-white p-4">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-slate-500">
          Seeded Accounts (password: password)
        </p>
        <div class="mt-2.5 flex flex-wrap gap-2">
          <button
            type="button"
            class="rounded-md border border-[#E2E8F0] bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
            @click="fillDemoAccount('admin@helpdesk.local')"
          >
            Admin
          </button>
          <button
            type="button"
            class="rounded-md border border-[#E2E8F0] bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
            @click="fillDemoAccount('dawit.net@helpdesk.local')"
          >
            Agent (Network)
          </button>
          <button
            type="button"
            class="rounded-md border border-[#E2E8F0] bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
            @click="fillDemoAccount('individual@customer.local')"
          >
            Customer (Individual)
          </button>
          <button
            type="button"
            class="rounded-md border border-[#E2E8F0] bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
            @click="fillDemoAccount('company@abyssinia.local')"
          >
            Customer (Company)
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

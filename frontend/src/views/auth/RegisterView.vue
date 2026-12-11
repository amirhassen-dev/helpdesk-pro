<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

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

const errorMessage = ref('')
const fieldErrors = ref({})

async function submitRegister() {
  errorMessage.value = ''
  fieldErrors.value = {}

  const payload = {
    name: form.name,
    email: form.email,
    phone: form.phone,
    password: form.password,
    password_confirmation: form.password_confirmation,
    customer_type: form.customer_type,
  }

  if (form.customer_type === 'company') {
    payload.organization_name = form.organization_name
    payload.organization_email = form.organization_email || null
    payload.organization_phone = form.organization_phone || null
    payload.organization_address = form.organization_address || null
  }

  try {
    await auth.register(payload)
    router.push(auth.homeRoute)
  } catch (err) {
    const res = err.response
    errorMessage.value = res?.data?.message || 'Registration failed. Please check the form.'
    fieldErrors.value = res?.data?.errors || {}
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 py-10">
    <div class="w-full max-w-lg space-y-6">
      <div class="text-center">
        <div
          class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-[#2563EB] font-mono text-base font-bold text-white shadow-xs"
        >
          IT
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
          Customer Registration
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          Register as an external Individual or Company requester
        </p>
      </div>

      <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-xs">
        <div
          v-if="errorMessage"
          class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700"
        >
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitRegister">
          <!-- Individual vs Company Toggle -->
          <div>
            <span class="block text-sm font-medium text-slate-700">Customer Type</span>
            <div class="mt-1.5 grid grid-cols-2 gap-2 rounded-lg bg-slate-100 p-1">
              <button
                type="button"
                class="rounded-md px-3 py-2 text-xs font-semibold transition"
                :class="
                  form.customer_type === 'individual'
                    ? 'bg-white text-[#2563EB] shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="form.customer_type = 'individual'"
              >
                Individual Customer
              </button>
              <button
                type="button"
                class="rounded-md px-3 py-2 text-xs font-semibold transition"
                :class="
                  form.customer_type === 'company'
                    ? 'bg-white text-[#2563EB] shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="form.customer_type = 'company'"
              >
                Company / Organization
              </button>
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="name" class="block text-sm font-medium text-slate-700">Full Name *</label>
              <input
                id="name"
                v-model="form.name"
                type="text"
                required
                placeholder="Abebe Bikila"
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
              />
              <p v-if="fieldErrors.name" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.name[0] }}
              </p>
            </div>

            <div>
              <label for="phone" class="block text-sm font-medium text-slate-700">
                Phone Number *
              </label>
              <input
                id="phone"
                v-model="form.phone"
                type="tel"
                required
                placeholder="+251911223344"
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
              />
              <p v-if="fieldErrors.phone" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.phone[0] }}
              </p>
            </div>
          </div>

          <div>
            <label for="reg-email" class="block text-sm font-medium text-slate-700">Email *</label>
            <input
              id="reg-email"
              v-model="form.email"
              type="email"
              required
              placeholder="you@example.com"
              class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.email[0] }}
            </p>
          </div>

          <!-- Conditional Company / customer_organizations fields -->
          <div
            v-if="form.customer_type === 'company'"
            class="space-y-3 rounded-lg border border-blue-200 bg-blue-50/50 p-4"
          >
            <p class="text-xs font-semibold uppercase tracking-wide text-[#2563EB]">
              Company Organization Details
            </p>

            <div>
              <label for="org-name" class="block text-xs font-medium text-slate-700">
                Company / Organization Name *
              </label>
              <input
                id="org-name"
                v-model="form.organization_name"
                type="text"
                :required="form.customer_type === 'company'"
                placeholder="Ethio Logistics PLC"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.organization_name" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.organization_name[0] }}
              </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
              <div>
                <label for="org-email" class="block text-xs font-medium text-slate-700">
                  Company Email
                </label>
                <input
                  id="org-email"
                  v-model="form.organization_email"
                  type="email"
                  placeholder="info@company.com"
                  class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
                />
              </div>

              <div>
                <label for="org-phone" class="block text-xs font-medium text-slate-700">
                  Company Phone
                </label>
                <input
                  id="org-phone"
                  v-model="form.organization_phone"
                  type="tel"
                  placeholder="+251115500000"
                  class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label for="org-address" class="block text-xs font-medium text-slate-700">
                Company Address
              </label>
              <input
                id="org-address"
                v-model="form.organization_address"
                type="text"
                placeholder="Bole Road, Addis Ababa"
                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="reg-password" class="block text-sm font-medium text-slate-700">
                Password *
              </label>
              <input
                id="reg-password"
                v-model="form.password"
                type="password"
                required
                minlength="8"
                placeholder="Min 8 characters"
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
              <p v-if="fieldErrors.password" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.password[0] }}
              </p>
            </div>

            <div>
              <label for="reg-password-confirm" class="block text-sm font-medium text-slate-700">
                Confirm Password *
              </label>
              <input
                id="reg-password-confirm"
                v-model="form.password_confirmation"
                type="password"
                required
                minlength="8"
                placeholder="Repeat password"
                class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
              />
            </div>
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-lg bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
          >
            {{ auth.loading ? 'Creating account...' : 'Register as Requester' }}
          </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
          Already have an account?
          <RouterLink to="/login" class="font-semibold text-[#2563EB] hover:underline">
            Sign in
          </RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

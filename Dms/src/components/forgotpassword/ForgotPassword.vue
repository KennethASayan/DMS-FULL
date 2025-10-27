<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import apiClient from '@/services/api'
import toast from '@/components/ui/message/toast'

const router = useRouter()
const email = ref('')
const loading = ref(false)

const handleSubmit = async () => {
  if (!email.value) return

  loading.value = true
  try {
    const response = await apiClient.post('/dms/forgot-password', {
      email: email.value,
    })

    toast.addToast({
      title: 'Success',
      description: 'Password reset link has been sent to your email.',
      type: 'success',
    })

    setTimeout(() => {
      router.push('/login')
    }, 2000)
  } catch (error: any) {
    toast.addToast({
      title: 'Error',
      description: error.response?.data?.message || 'Failed to send reset link',
      type: 'error',
    })
  } finally {
    loading.value = false
  }
}
</script>
<template>
  <div class="min-h-screen bg-gray-100 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-lg shadow">
      <div>
        <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">Forgot Password</h2>
        <p class="mt-2 text-center text-sm text-gray-600">
          Enter your email address to receive a password reset link
        </p>
      </div>

      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div>
          <label for="email" class="sr-only">Email address</label>
          <input
            id="email"
            name="email"
            type="email"
            required
            v-model="email"
            class="appearance-none rounded relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
            placeholder="Enter your email address"
          />
        </div>

        <div>
          <button
            type="submit"
            :disabled="loading"
            class="w-full bg-green-500 text-white rounded-md py-2 text-base font-medium cursor-pointer hover:bg-green-600 transition-colors"
          >
            <span v-if="loading" class="flex items-center justify-center">
              <svg
                class="animate-spin h-5 w-5 text-white mr-2"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
              >
                <circle
                  class="opacity-25"
                  cx="12"
                  cy="12"
                  r="10"
                  stroke="currentColor"
                  stroke-width="4"
                ></circle>
                <path
                  class="opacity-75"
                  fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                ></path>
              </svg>
              Sending...
            </span>
            <span v-else>Send Reset Link</span>
          </button>
        </div>

        <div class="text-center">
          <router-link to="/login" class="text-sm text-blue-600 hover:text-blue-800">
            Back to Login
          </router-link>
        </div>
      </form>
    </div>
  </div>
</template>

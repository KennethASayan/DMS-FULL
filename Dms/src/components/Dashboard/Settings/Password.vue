<script setup lang="ts">
import { ref } from 'vue'
import { userProfileApi } from '@/components/Dashboard/Settings/index'
import toast from '@/components/ui/message/toast'
import { EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline'

const currentPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const isLoading = ref(false)

// Refs for password visibility
const currentPasswordVisible = ref(false)
const newPasswordVisible = ref(false)
const confirmPasswordVisible = ref(false)

const handlePasswordUpdate = async () => {
  if (newPassword.value !== confirmPassword.value) {
    toast.addToast({
      title: 'Error',
      description: 'New password and confirm password do not match',
      type: 'error'
    })
    return
  }

  try {
    isLoading.value = true
    await userProfileApi.updatePassword({
      currentPassword: currentPassword.value,
      password: newPassword.value,
      password_confirmation: confirmPassword.value
    })

    // Clear form
    currentPassword.value = ''
    newPassword.value = ''
    confirmPassword.value = ''

    toast.addToast({
      title: 'Success',
      description: 'Password updated successfully',
      type: 'success'
    })
  } catch (error: any) {
    toast.addToast({
      title: 'Error',
      description: error.response?.data?.message || 'Failed to update password',
      type: 'error'
    })
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="bg-white dark:bg-gray-800 rounded-xl p-6 sm:p-8 border border-gray-200 dark:border-gray-700">
    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Update password</h3>
    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
      Ensure your account is using a long, random password to stay secure
    </p>
    <form @submit.prevent="handlePasswordUpdate" class="mt-6 space-y-6">
      <div>
        <label for="current-password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Current password
        </label>
        <div class="mt-2 relative">
          <input
            id="current-password"
            v-model="currentPassword"
            :type="currentPasswordVisible ? 'text' : 'password'"
            required
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2 pr-10"
            placeholder="Current password"
          />
          <button
            type="button"
            @click="currentPasswordVisible = !currentPasswordVisible"
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm leading-5"
          >
            <EyeIcon v-if="!currentPasswordVisible" class="h-5 w-5 text-gray-400" />
            <EyeSlashIcon v-else class="h-5 w-5 text-gray-400" />
          </button>
        </div>
      </div>
      <div>
        <label for="new-password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          New password
        </label>
        <div class="mt-2 relative">
          <input
            id="new-password"
            v-model="newPassword"
            :type="newPasswordVisible ? 'text' : 'password'"
            required
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2 pr-10"
            placeholder="New password"
          />
          <button
            type="button"
            @click="newPasswordVisible = !newPasswordVisible"
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm leading-5"
          >
            <EyeIcon v-if="!newPasswordVisible" class="h-5 w-5 text-gray-400" />
            <EyeSlashIcon v-else class="h-5 w-5 text-gray-400" />
          </button>
        </div>
      </div>
      <div>
        <label for="confirm-password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Confirm password
        </label>
        <div class="mt-2 relative">
          <input
            id="confirm-password"
            v-model="confirmPassword"
            :type="confirmPasswordVisible ? 'text' : 'password'"
            required
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2 pr-10"
            placeholder="Confirm password"
          />
          <button
            type="button"
            @click="confirmPasswordVisible = !confirmPasswordVisible"
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm leading-5"
          >
            <EyeIcon v-if="!confirmPasswordVisible" class="h-5 w-5 text-gray-400" />
            <EyeSlashIcon v-else class="h-5 w-5 text-gray-400" />
          </button>
        </div>
      </div>
      <div class="pt-5 text-end">
        <button
          type="submit"
          :disabled="isLoading"
          class="inline-flex justify-end rounded-lg border border-transparent bg-green-600 py-2 px-6 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <span v-if="!isLoading">Save Password</span>
          <span v-else class="flex items-center">
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Saving...
          </span>
        </button>
      </div>
    </form>
  </div>
</template>

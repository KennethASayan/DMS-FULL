<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { userProfileApi } from '@/components/Dashboard/Settings/index'
import toast from '@/components/ui/message/toast'

const name = ref('')
const email = ref('')
const department = ref('')
const status = ref('')
const isLoading = ref(false)

onMounted(async () => {
  try {
    isLoading.value = true
    const userData = await userProfileApi.getProfile()
    name.value = userData.fullName
    email.value = userData.email
    department.value = userData.name // department is stored in name field
    status.value = userData.status
  } catch (error: any) {
    toast.addToast({
      title: 'Error',
      description: 'Failed to load profile data',
      type: 'error'
    })
  } finally {
    isLoading.value = false
  }
})

const handleSubmit = async () => {
  try {
    isLoading.value = true
    await userProfileApi.updateProfile({
      fullName: name.value,
      email: email.value,
    })

    toast.addToast({
      title: 'Success',
      description: 'Profile updated successfully',
      type: 'success'
    })
  } catch (error: any) {
    toast.addToast({
      title: 'Error',
      description: error.response?.data?.message || 'Failed to update profile',
      type: 'error'
    })
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="bg-white dark:bg-gray-800 rounded-xl p-6 sm:p-8 border border-gray-200 dark:border-gray-700">
    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Profile information</h3>
    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
      Update your name and email address.
    </p>
    <form @submit.prevent="handleSubmit" class="mt-6 space-y-6">
      <div>
        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Full Name
        </label>
        <div class="mt-2">
          <input
            id="name"
            v-model="name"
            type="text"
            required
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2"
            placeholder="Enter your name"
          />
        </div>
      </div>
      <div>
        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Email address
        </label>
        <div class="mt-2">
          <input
            id="email"
            v-model="email"
            type="email"
            required
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2"
            placeholder="Enter your email"
          />
        </div>
      </div>
      <!-- Add department field (readonly) -->
      <div>
        <label for="department" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Username
        </label>
        <div class="mt-2">
          <input
            id="department"
            v-model="department"
            type="text"
            readonly
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white bg-gray-50 dark:bg-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2 cursor-not-allowed"
          />
        </div>
      </div>
      <!-- Add status field (readonly) -->
      <div>
        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Status
        </label>
        <div class="mt-2">
          <input
            id="status"
            v-model="status"
            type="text"
            readonly
            class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white bg-gray-50 dark:bg-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm p-2 cursor-not-allowed"
          />
        </div>
      </div>
       <div class="pt-5 text-end">
        <button
          type="submit"
          :disabled="isLoading"
          class="inline-flex justify-end rounded-lg border border-transparent bg-green-600 py-2 px-6 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <span v-if="!isLoading">Save</span>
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

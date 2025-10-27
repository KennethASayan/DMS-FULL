<script setup lang="ts">
import { ref, watch, defineProps, defineEmits, computed } from 'vue'
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import Button from '@/components/ui/button/Button.vue'
import type { User, Office } from '@/types/user'
import { createUserApi, updateUserApi } from '@/components/store/ManageUser'
import { offices } from '@/data/users'
import toast from '@/components/ui/message/toast'

const props = defineProps<{
    isOpen: boolean
    currentUser: User | null
}>()

const emit = defineEmits(['close', 'user-saved'])
const isLoading = ref(false)

// Define the specific role type to be extra clear
type UserRole = 'admin' | 'user' | 'guest';

// Initialize form with default values, using the correct 'role' property name
const initialFormState = {
    fullName: '',
    name: '',
    email: '',
    password: '',
    role: '' as UserRole, // ⬅️ Corrected property name to 'role'
    office: { id: '', name: '', code: '' },
    division: '',
    status: 'Activated' as const,
}

const form = ref<Partial<User & { password?: string; role: UserRole }>>(initialFormState)
const isNewUser = computed(() => !props.currentUser)

// Office helper function
const getOfficeById = (id: string): Office | undefined => {
    return offices.find((o) => o.id === id)
}

// Watch for modal open/close to reset form
watch(
    () => props.isOpen,
    (newVal) => {
        if (newVal) {
            if (props.currentUser) {
                // Edit mode - populate form with user data
                const { password, ...userData } = props.currentUser
                form.value = {
                    ...userData,
                    role: (props.currentUser.role as UserRole),
                } // ⬅️ Correctly populate the role
                // ⚠️ FIX: Correctly map 'division' from currentUser.division
                form.value.division = props.currentUser.division
                form.value.password = '' // Clear password field for security
            } else {
                // Create mode - reset form
                form.value = { ...initialFormState }
            }
        }
    },
    { immediate: true },
)

const validateForm = () => {
    const requiredFields = {
        fullName: 'Full Name',
        name: 'Username',
        email: 'Email',
        division: 'Division',
        status: 'Status',
        role: 'User Role', // ⬅️ Validate the 'role' field
    }

    for (const [field, label] of Object.entries(requiredFields)) {
        const value = form.value[field as keyof typeof form.value]
        if (!value) {
            toast.addToast({
                title: 'Validation Error',
                description: `${label} is required.`,
                type: 'error',
            })
            return false
        }
    }

    // Validate password length for new users
    if (isNewUser.value && form.value.password && form.value.password.length < 6) {
        toast.addToast({
            title: 'Validation Error',
            description: 'Password must be at least 6 characters long.',
            type: 'error',
        })
        return false
    }

    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(form.value.email || '')) {
        toast.addToast({
            title: 'Validation Error',
            description: 'Please enter a valid email address.',
            type: 'error',
        })
        return false
    }

    return true
}

// Save user handler
const handleSaveUser = async () => {
    if (!validateForm()) return

    isLoading.value = true
    try {
        const userData = {
            fullName: form.value.fullName,
            name: form.value.name,
            email: form.value.email,
            password: form.value.password, // Include password in the request
            division: form.value.division,
            status: form.value.status,
            role: form.value.role as User['role'], // ⬅️ Correctly pass the role to the API
        }

        if (props.currentUser) {
            // Update existing user
            try {
                await updateUserApi(String(props.currentUser.id), userData)
                toast.addToast({
                    title: 'Success',
                    description: `${form.value.fullName}'s account updated successfully!`,
                    type: 'success',
                })
                emit('user-saved')
                closeModal()
            } catch (error: any) {
                // Handle specific validation errors
                if (error.errors) {
                    if (error.errors.email) {
                        toast.addToast({
                            title: 'Validation Error',
                            description: `Email update failed for ${form.value.fullName}: ${error.errors.email[0]}`,
                            type: 'error',
                        })
                    }
                    if (error.errors.name) {
                        toast.addToast({
                            title: 'Validation Error',
                            description: `Username update failed for ${form.value.fullName}: ${error.errors.name[0]}`,
                            type: 'error',
                        })
                    }
                } else {
                    toast.addToast({
                        title: 'Error',
                        description: `Failed to update ${form.value.fullName}'s account`,
                        type: 'error',
                    })
                }
                throw error
            }
        } else {
            // Create new user
            try {
                await createUserApi(userData)
                toast.addToast({
                    title: 'Success',
                    description: `${form.value.fullName}'s account created successfully!`,
                    type: 'success',
                })
                emit('user-saved')
                closeModal()
            } catch (error: any) {
                if (error.response?.data?.errors) {
                    const errors = error.response.data.errors
                    if (errors.name) {
                        toast.addToast({
                            title: 'Error',
                            description: `Username already taken for ${form.value.fullName}`,
                            type: 'error',
                        })
                    }
                    if (errors.email) {
                        toast.addToast({
                            title: 'Validation Error',
                            description: `Email already registered for ${form.value.fullName}`,
                            type: 'error',
                        })
                    }
                } else {
                    toast.addToast({
                        title: 'Error',
                        description: `Failed to create account for ${form.value.fullName}`,
                        type: 'error',
                    })
                }
                throw error
            }
        }

        emit('user-saved')
        closeModal()
    } catch (error: any) {
        console.error('Error saving user:', error)
    } finally {
        isLoading.value = false
    }
}

const closeModal = () => {
    form.value = { ...initialFormState }
    emit('close')
}
</script>

<template>
    <Dialog :is-open="isOpen" @close="closeModal" :title="isNewUser ? 'Add New Account' : 'Update Account'" type="modal"
        :close-on-overlay-click="true">
        <form @submit.prevent="handleSaveUser" class="space-y-4 p-4 text-black">
            <div>
                <label for="fullName" class="block text-sm font-medium text-gray-700">Full Name</label>
                <input type="text" id="fullName" v-model="form.fullName" placeholder="e.g., Juan Dela Cruz"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2" />
            </div>
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                <input type="text" id="username" v-model="form.name" placeholder="e.g., juan.cruz"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2" />
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" id="email" v-model="form.email" placeholder="e.g., juan.cruz@example.com"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2" />
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" id="password" v-model="form.password"
                    :placeholder="isNewUser ? 'Enter password' : 'Leave blank to keep current'"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2"
                    :required="isNewUser" />
            </div>
            <div>
                <label for="division" class="block text-sm font-medium text-gray-700">Office/Division</label>
                <select id="division" v-model="form.division"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2">
                    <option value="" disabled>-- Select Office --</option>
                    <option value="Admin Division">Admin Division</option>
                    <option value="Finance Division">Finance Division</option>
                    <option value="System Admin">System Admin</option>
                    <option value="Legal Division">Legal Division</option>
                    <option value="Pmd">Pmd</option>
                    <option value="RSCIG">RSCIG</option>
                    <option value="ED">ED</option>
                    <option value="CDD">CDD</option>
                    <option value="LPDD">LPDD</option>
                    <option value="SMD">SMD</option>
                    <option value="ARDTS-Task Force">ARDTS-Task Force</option>
                    <option value="ARD MS">ARD MS</option>
                    <option value="ARD TS">ARD TS</option>
                    <option value="ORED">ORED</option>
                    <option value="Records Unit">Records Unit</option>
                    <option value="RICT">RICT</option>
                </select>
            </div>
            <div>
                <label for="userRole" class="block text-sm font-medium text-gray-700">User Role</label>
                <select id="userRole" v-model="form.role"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2">
                    <option value="" disabled>-- Select Role --</option>
                    <option value="admin">Admin</option>
                    <option value="user">User</option>
                    <option value="guest">Guest</option>
                </select>
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <select id="status" v-model="form.status"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2">
                    <option value="Activated">Activated</option>
                    <option value="Deactivated">Deactivated</option>
                </select>
            </div>
        </form>
        <template #footer>
            <div class="flex justify-end space-x-2">
                <Button @click="closeModal" type="button" variant="danger"
                    class="w-full sm:w-auto px-4 py-2 text-white rounded-md transition-colors text-sm md:text-base">
                    Cancel
                </Button>
                <Button type="submit" @click="handleSaveUser" :disabled="isLoading" variant="success"
                    class="w-full sm:w-auto text-white">
                    {{ isLoading ? 'Saving...' : isNewUser ? 'Add Account' : 'Update Account' }}
                </Button>
            </div>
        </template>
    </Dialog>
</template>

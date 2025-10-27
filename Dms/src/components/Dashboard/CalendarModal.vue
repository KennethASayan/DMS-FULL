<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import apiClient from '@/services/api'

interface Document {
  id: number
  documentNo: string
  subject: string
  dueDate: string
  artaDeadline: string
  pendingFinalActionOffices: string[]
}

const props = defineProps<{
  isOpen: boolean
}>()

const emit = defineEmits(['close'])

const currentDate = ref(new Date())
const documentsData = ref<Record<string, Document[]>>({})
const isLoading = ref(false)

const currentMonth = computed(() => currentDate.value.toLocaleString('en-US', { month: 'long' }))
const currentYear = computed(() => currentDate.value.getFullYear())

const daysInMonth = computed(() => {
  const year = currentDate.value.getFullYear()
  const month = currentDate.value.getMonth()
  return new Date(year, month + 1, 0).getDate()
})

const firstDayOfMonth = computed(() => {
  const year = currentDate.value.getFullYear()
  const month = currentDate.value.getMonth()
  return new Date(year, month, 1).getDay()
})

const calendarDays = computed(() => {
  const days = []
  for (let i = 0; i < firstDayOfMonth.value; i++) {
    days.push(null)
  }
  for (let i = 1; i <= daysInMonth.value; i++) {
    days.push(i)
  }
  return days
})

// Fetch calendar data from API
const fetchCalendarData = async () => {
  isLoading.value = true
  try {
    const response = await apiClient.get('/dms/documents/calendar', {
      params: {
        year: currentDate.value.getFullYear(),
        month: currentDate.value.getMonth() + 1, // JavaScript months are 0-indexed
      },
    })
    documentsData.value = response.data.documents || {}
  } catch (error) {
    console.error('Error fetching calendar data:', error)
    documentsData.value = {}
  } finally {
    isLoading.value = false
  }
}

const highlightedDates = computed<number[]>(() => {
  const dates = new Set<number>()
  Object.keys(documentsData.value).forEach((dateStr) => {
    const date = new Date(dateStr)
    if (
      date.getMonth() === currentDate.value.getMonth() &&
      date.getFullYear() === currentDate.value.getFullYear()
    ) {
      dates.add(date.getDate())
    }
  })
  return Array.from(dates)
})

const isHighlighted = (day: number | null) => {
  return day !== null && highlightedDates.value.includes(day)
}

const selectedDayReminders = ref<Document[]>([])
const selectedDate = ref<Date | null>(null)

const selectDay = (day: number | null) => {
  if (day === null) {
    selectedDayReminders.value = []
    selectedDate.value = null
    return
  }

  // Create date in local timezone to avoid timezone shifting issues
  const year = currentDate.value.getFullYear()
  const month = currentDate.value.getMonth()
  const newSelectedDate = new Date(year, month, day, 0, 0, 0, 0)
  selectedDate.value = newSelectedDate

  // Format date as YYYY-MM-DD in local timezone
  const dateKey = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`

  console.log('Selected date:', dateKey, 'Available dates:', Object.keys(documentsData.value))
  selectedDayReminders.value = documentsData.value[dateKey] || []
}

const goToPreviousMonth = () => {
  currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() - 1, 1)
  selectDay(1)
}

const goToNextMonth = () => {
  currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() + 1, 1)
  selectDay(1)
}

const close = () => {
  emit('close')
}

const initializeCalendar = () => {
  const today = new Date()
  currentDate.value = today
  selectDay(today.getDate())
  fetchCalendarData()
}

// Watch for dialog open and month changes
watch(
  () => props.isOpen,
  (newVal) => {
    if (newVal) {
      initializeCalendar()
    }
  },
  { immediate: true },
)

watch(currentDate, () => {
  fetchCalendarData()
})

const reminderCurrentDate = computed(() => {
  if (selectedDate.value) {
    const options: Intl.DateTimeFormatOptions = { weekday: 'long', month: 'long', day: 'numeric' }
    return selectedDate.value.toLocaleDateString('en-US', options)
  }
  const today = new Date()
  const options: Intl.DateTimeFormatOptions = { weekday: 'long', month: 'long', day: 'numeric' }
  return today.toLocaleDateString('en-US', options)
})
</script>

<template>
  <Dialog :is-open="props.isOpen" @close="close" title="Document Calendar"
    title-description="View and manage deadlines and schedules for documents." type="modal"
    :close-on-overlay-click="true">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4 h-[330px] overflow-hidden">
      <div class="flex flex-col h-full">
        <div class="flex items-center justify-between mb-4">
          <button @click="goToPreviousMonth" class="p-1 rounded-full hover:bg-gray-100">
            <ChevronLeftIcon class="h-5 w-5 text-gray-700" />
          </button>
          <span class="text-lg font-semibold text-gray-800">{{ currentMonth }} {{ currentYear }}</span>
          <button @click="goToNextMonth" class="p-1 rounded-full hover:bg-gray-100">
            <ChevronRightIcon class="h-5 w-5 text-gray-700" />
          </button>
        </div>

        <div class="grid grid-cols-7 text-center text-sm font-medium text-gray-500 mb-2">
          <span>Sun</span>
          <span>Mon</span>
          <span>Tue</span>
          <span>Wed</span>
          <span>Thu</span>
          <span>Fri</span>
          <span>Sat</span>
        </div>

        <div v-if="isLoading" class="flex items-center justify-center h-full">
          <div class="text-gray-500">Loading...</div>
        </div>

        <div v-else class="grid grid-cols-7 gap-1">
          <div v-for="(day, index) in calendarDays" :key="index" :class="[
            'p-2 rounded-md flex items-center justify-center text-sm cursor-pointer transition-colors',
            day === null ? 'bg-gray-50 text-gray-300 cursor-default' : 'text-gray-800 bg-white hover:bg-blue-50',
            isHighlighted(day) ? 'bg-red-100 text-red-700 font-semibold hover:bg-red-200' : '',
            selectedDate &&
              day === selectedDate.getDate() &&
              currentDate.getMonth() === selectedDate.getMonth() &&
              currentDate.getFullYear() === selectedDate.getFullYear()
              ? 'ring-2 ring-blue-500 ring-inset'
              : '',
          ]" @click="selectDay(day)">
            {{ day }}
          </div>
        </div>
      </div>

      <div class="flex flex-col border-t md:border-t-0 md:border-l pt-4 md:pt-0 md:pl-6 h-full overflow-y-auto">
        <div class="flex justify-between items-center mb-2">
          <p class="text-sm font-medium text-gray-700">Reminders: {{ reminderCurrentDate }}</p>
        </div>
        <div v-if="isLoading" class="flex items-center justify-center h-full">
          <div class="text-gray-500 text-sm">Loading reminders...</div>
        </div>
        <div v-else-if="selectedDayReminders.length > 0" class="space-y-2">
          <div v-for="reminder in selectedDayReminders" :key="reminder.id"
            class="bg-red-50 border-l-4 border-red-500 p-3 rounded-md hover:bg-red-100 transition-colors">
            <p class="font-semibold text-sm text-red-900">
              {{
                new Date(reminder.dueDate).toLocaleDateString('en-US', {
                  month: 'long',
                  day: 'numeric',
                })
              }}
            </p>
            <p class="text-xs text-red-800 mt-1">
              <span class="font-medium">Document:</span> {{ reminder.documentNo }}
            </p>
            <p class="text-xs text-red-700 mt-1 line-clamp-2">
              <span class="font-medium">Subject:</span> {{ reminder.subject }}
            </p>
            <p class="text-xs text-red-700 mt-2">
              <span class="font-medium">Pending Offices:</span>
              <span class="block mt-1">{{ reminder.pendingFinalActionOffices.join(', ') }}</span>
            </p>
          </div>
        </div>
        <div v-else class="flex items-center justify-center h-full">
          <div class="text-gray-500 text-sm text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-2 text-gray-400" fill="none"
              viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <p>No due documents for this day</p>
          </div>
        </div>
      </div>
    </div>

    <template #footer>
      <button type="button"
        class="inline-flex justify-center text-end rounded-md border border-transparent bg-blue-100 px-4 py-2 text-sm font-medium text-blue-900 hover:bg-blue-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 transition-colors"
        @click="close">
        Close
      </button>
    </template>
  </Dialog>
</template>

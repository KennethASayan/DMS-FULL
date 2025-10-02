<script setup lang="ts">
import { ref, reactive, watch, computed, onMounted, onUnmounted } from 'vue'
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import Button from '@/components/ui/button/Button.vue'
import DatePicker from '@/components/ui/datepicker/Datepicker.vue'
import { PrinterIcon } from '@heroicons/vue/24/outline'
import apiClient from '@/services/api'
import toast from '@/components/ui/message/toast'
import type {
  FormData,
  ValidationState,
} from '@/components/Dashboard/IncomingDocuments/Incomingdocument(foradding)/index'

const props = defineProps<{
  isOpen: boolean
}>()

const emit = defineEmits(['close'])

// Create a constant for the initial form state
const initialFormState = {
  receivingOffice: '',
  documentNo: '',
  dateReceived: null,
  timeReceived: '',
  documentDeadline: null,
  artaDeadline: '',
  documentClassification: '',
  subject: '',
  senderName: '',
  dateTimeReceivedByOredOrHea: null, // Changed from dateTimeReceivedByOredDate
  timeReceivedByOredOrHea: '', // Changed from dateTimeReceivedByOredTime
  remarksFromOredOrHea: '', // Changed from remarksFromOredHea
  referredTo: [],
  dateTimeReleasedToBureaus: null,
  dateTimeReleasedToBureausTime: '',
  redInstructions: [],
  redInstructionsTimestamp: '',
  dateTimeReceivedByOard: null,
  dateTimeReceivedByOardTime: '',
  dateTimeReceivedByFinalAction: null,
  dateTimeReceivedByFinalActionTime: '',
  finalActionOffice: [],
  instructionsForFinalAction: '',
  instructionType: '',
  ardInstructions: '',
  routeForApproval: {
    dateTimeReceivedByOard: null,
    timeReceivedByOard: '',
    dateTimeReceivedByOred: null,
    timeReceivedByOred: '',
    dateTimeReleasedToActionOffice: null,
    timeReleasedToActionOffice: '',
  },
  dateReturnedToActionOfficeForRevision: null,
  dateReceivedByOardAfterRevision: null,
  dateReturnedToActionOfficeForRevision2: null,
  dateReceivedByOredAfterRevision: null,
  dateTimeDocumentRerouted: null,
  dateTimeDocumentReroutedTime: '',
  dateTimeReceivedByReroutedOffice: null,
  dateTimeReceivedByReroutedOfficeTime: '',
  reRoutedTo: [],
  noComplianceRequired: false,
  uploadingFinalAction: {
    dateReleased: null,
    mode: [],
  },
}

const form = ref<FormData>({ ...initialFormState })
const validation = reactive<ValidationState>({
  receivingOffice: '',
  documentNo: '',
  dateReceived: '',
  timeReceived: '',
  originalDocument: '',
  documentClassification: '',
  subject: '',
  senderName: '',
  referredTo: '',
  finalActionOffice: '',
  instructionsForFinalAction: '',
  redInstructions: '',
  redInstructionsTimestamp: '',
  timeReceivedByOredOrHea: '',
  instructionType: '',
  remarksFromOredOrHea: '',
  dateTimeReceivedByOredOrHea: '', // Add this line
})

const isLoading = ref(false)
const formSubmitted = ref(false)
const showConfirmClose = ref(false)
const formRef = ref<HTMLFormElement | null>(null)
const fetchedOffice = ref('')
const fetchedDocNumber = ref('')
const createdDocumentId = ref<number | null>(null)
const isLoadingSuggestions = ref(false)
const showSuggestions = ref(false)
const subjectSuggestions = ref([])
const debounceTimeout = ref(null)

// Add these methods
const handleSubjectInput = (event) => {
  const query = event.target.value

  if (debounceTimeout.value) clearTimeout(debounceTimeout.value)

  debounceTimeout.value = setTimeout(async () => {
    if (query.length >= 3) {
      isLoadingSuggestions.value = true
      try {
        const response = await apiClient.get('/dms/subject-suggestions', {
          params: { query },
        })
        subjectSuggestions.value = response.data
      } catch (error) {
        console.error('Error fetching suggestions:', error)
        subjectSuggestions.value = []
      } finally {
        isLoadingSuggestions.value = false
      }
    } else {
      subjectSuggestions.value = []
    }
  }, 300)
}

const handleSuggestionBlur = () => {
  setTimeout(() => {
    showSuggestions.value = false
  }, 200)
}

const selectSuggestion = (suggestion) => {
  form.value.subject = suggestion
  showSuggestions.value = false
  subjectSuggestions.value = []
}

// Clean up on component unmount
onUnmounted(() => {
  if (debounceTimeout.value) {
    clearTimeout(debounceTimeout.value)
  }
})

const fetchUserDepartment = async () => {
  try {
    const response = await apiClient.get('/dms/user-department')
    fetchedOffice.value = response.data.user_dept
    form.value.receivingOffice = response.data.user_dept
  } catch (error) {
    console.error('Error fetching user department:', error)
  }
}

const generateDocumentNumber = async () => {
  try {
    const response = await apiClient.get('/dms/generate-document-number')
    if (response.data && response.data.document_no) {
      fetchedDocNumber.value = response.data.document_no
      form.value.documentNo = response.data.document_no
    } else {
      console.error('Invalid response format:', response)
    }
  } catch (error) {
    console.error('Error generating document number:', error)
    if (error.response) {
      console.error('Error response:', error.response.data)
    }
  }
}

watch(
  () => props.isOpen,
  async (newValue) => {
    if (newValue) {
      await fetchUserDepartment()
      await generateDocumentNumber()
    }
  },
)

onMounted(async () => {
  await fetchUserDepartment()
  await generateDocumentNumber()
})

const addBusinessDays = (date: Date, days: number): Date => {
  const result = new Date(date)
  let addedDays = 0
  while (addedDays < days) {
    result.setDate(result.getDate() + 1)
    if (result.getDay() !== 0 && result.getDay() !== 6) {
      addedDays++
    }
  }
  return result
}

const formatMonthDayYear = (date: any): string => {
  if (!date) return ''
  if (!(date instanceof Date)) {
    date = new Date(date)
  }
  if (isNaN(date.getTime())) {
    return ''
  }
  const options: Intl.DateTimeFormatOptions = { year: 'numeric', month: 'long', day: 'numeric' }
  return date.toLocaleDateString('en-US', options)
}

const resetForm = () => {
  // Reset form state
  form.value = {
    ...initialFormState,
    receivingOffice: fetchedOffice.value,
    documentNo: fetchedDocNumber.value,
  }

  // Reset validation
  Object.keys(validation).forEach((key) => {
    validation[key as keyof ValidationState] = ''
  })

  // Reset file input and filename
  if (uploadFileRef.value) {
    uploadFileRef.value.value = '' // Clear file input
  }
  uploadedFileName.value = '' // Reset filename display

  // Reset other states
  formSubmitted.value = false
  createdDocumentId.value = null
}

const handleClose = () => {
  if (formSubmitted.value) {
    resetForm()
    emit('close')
  } else {
    showConfirmClose.value = true
  }
}

const confirmClose = () => {
  showConfirmClose.value = false
  emit('close')
  resetForm()
}

const cancelClose = () => {
  showConfirmClose.value = false
}

const artaDeadline = computed(() => {
  if (form.value.documentDeadline) {
    return 'Not Applicable'
  }
  if (form.value.dateReceived) {
    try {
      const receivedDate = new Date(form.value.dateReceived)
      const artaDate = addBusinessDays(receivedDate, 5)
      return formatMonthDayYear(artaDate)
    } catch (error) {
      console.error('Error calculating ARTA deadline:', error)
    }
  }
  return ''
})

watch(
  () => artaDeadline.value,
  (newValue) => {
    form.value.artaDeadline = newValue
  },
  { immediate: true },
)

const isOred = computed(() => {
  return form.value.receivingOffice.toUpperCase() === 'ORED'
})

const canEditOredFields = computed(() => {
  return isOred.value
})

const validateForm = () => {
  let isValid = true
  Object.keys(validation).forEach((key) => {
    validation[key as keyof ValidationState] = ''
  })

  // Basic validation for required fields
  const requiredFields: (keyof FormData)[] = [
    'dateReceived',
    'timeReceived',
    'documentClassification',
    'subject',
    'senderName',
  ]

  // ORED-specific validation - only run if user has ORED permissions
  if (canEditOredFields.value) {
    // Validate date and time received by ORED
    if (!form.value.dateTimeReceivedByOredOrHea) {
      validation.dateTimeReceivedByOredOrHea = 'This field is required.'
      isValid = false
    }
    if (!form.value.timeReceivedByOredOrHea) {
      validation.timeReceivedByOredOrHea = 'This field is required.'
      isValid = false
    }
    if (!form.value.remarksFromOredOrHea) {
      validation.remarksFromOredOrHea = 'This field is required.'
      isValid = false
    }

    // Validate referred offices
    if (!form.value.referredTo || form.value.referredTo.length === 0) {
      validation.referredTo = 'Please select at least one office to refer to.'
      isValid = false
    }

    // Validate RED's instructions
    if (!form.value.redInstructions || form.value.redInstructions.length === 0) {
      validation.redInstructions = 'Please select at least one RED instruction.'
      isValid = false
    }

    // Validate remarks timestamp
    if (!form.value.redInstructionsTimestamp) {
      validation.redInstructionsTimestamp = "RED's instructions remarks are required."
      isValid = false
    }
  }

  // Check original document
  if (!uploadFileRef.value?.files?.[0]) {
    validation.originalDocument = 'This field is required.'
    isValid = false
  }

  requiredFields.forEach((field) => {
    const value = form.value[field]
    if (!value || (Array.isArray(value) && value.length === 0)) {
      validation[field as keyof ValidationState] = 'This field is required.'
      isValid = false
    }
  })

  return isValid
}
const formatDate = (date: Date | null): string => {
  if (!date) return ''
  return date.toISOString().split('T')[0]
}
// (editdocumentdrawer.vue or similar Vue component)

const submitForm = async () => {
  if (!validateForm()) {
    console.error('Form validation failed.')
    return
  }

  isLoading.value = true

  try {
    const formData = new FormData()

    // Only include common fields that all departments can access
    const commonFields = {
      receivingOffice: form.value.receivingOffice,
      documentNo: form.value.documentNo,
      dateReceived: formatDate(form.value.dateReceived),
      timeReceived: form.value.timeReceived || '',
      documentDeadline: formatDate(form.value.documentDeadline),
      artaDeadline: form.value.artaDeadline,
      documentClassification: form.value.documentClassification,
      subject: form.value.subject,
      senderName: form.value.senderName,
    }

    // Add common fields to formData
    Object.entries(commonFields).forEach(([key, value]) => {
      if (value) {
        formData.append(key, value)
      }
    })

    // Only add ORED-specific fields if user is from ORED
    if (canEditOredFields.value) {
      if (form.value.dateTimeReceivedByOredOrHea) {
        formData.append('dateReceivedByOredOrHea',formatDate(form.value.dateTimeReceivedByOredOrHea))
        formData.append('timeReceivedByOredOrHea', form.value.timeReceivedByOredOrHea || '')
      }

     // Fix the date and time released to bureaus fields
    if (form.value.dateTimeReleasedToBureaus) {
      formData.append('date_released_to_bureaus', formatDate(form.value.dateTimeReleasedToBureaus))
    }
    if (form.value.dateTimeReleasedToBureausTime) {
      formData.append('time_released_to_bureaus', form.value.dateTimeReleasedToBureausTime)
    }

      formData.append('remarksFromOredOrHea', form.value.remarksFromOredOrHea || '')
      formData.append('referredTo', JSON.stringify(form.value.referredTo || []))
      formData.append('redInstructions', JSON.stringify(form.value.redInstructions || []))
      formData.append('redInstructionsRemark', form.value.redInstructionsTimestamp || '')
    }

    // Handle file upload
    if (uploadFileRef.value?.files?.[0]) {
      formData.append('originalDocument', uploadFileRef.value.files[0])
    }

    const response = await apiClient.post('/dms/documents', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    })

    if (response.status === 201) {
      console.log('Document created successfully:', response.data)
      formSubmitted.value = true
      createdDocumentId.value = response.data.document.incoming_initial_id

      // 👇 ADD THE SUCCESS TOAST HERE
      toast.addToast({
          title: 'Success!',
          description: 'Document created and logged successfully.',
          type: 'success',
      })
    }
  } catch (error) {
    console.error('Form submission error:', error.response?.data || error)
    // It's good practice to also show an error toast if available
    toast.addToast({
        title: 'Error',
        description: error.response?.data?.message || 'Failed to create document.',
        type: 'error',
    })
  } finally {
    isLoading.value = false
  }
}

const uploadFileRef = ref<HTMLInputElement | null>(null)
const triggerFileUpload = () => {
  uploadFileRef.value?.click()
}

const uploadedFileName = ref('')
const handleFileChange = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files?.length) {
    const file = input.files[0]

    // Check if file is PDF
    if (file.type !== 'application/pdf') {
      // Show error toast with all required parameters
      toast.error(
        'Invalid File Type', // title
        'Please upload PDF files only', // description
        3000, // duration in milliseconds
      )
      // Reset the file input
      input.value = ''
      uploadedFileName.value = ''
      return
    }

    // If file is PDF, proceed as normal
    uploadedFileName.value = file.name
    console.log('File selected:', uploadedFileName.value)
  }
}

const uploadedFinalActionFileName = ref('')
const uploadFinalActionRef = ref<HTMLInputElement | null>(null)
const triggerFinalActionUpload = () => {
  uploadFinalActionRef.value?.click()
}

const addDateTimeStamp = (event: FocusEvent) => {
  const textarea = event.target as HTMLTextAreaElement
  const fieldName = textarea.getAttribute('data-field')

  if (!fieldName || !(fieldName in form.value)) {
    console.warn(`Field ${fieldName} not found in form`)
    return
  }

  const field = fieldName as keyof FormData

  const currentValue = form.value[field]

  if (typeof currentValue === 'string' && !currentValue.includes('Date and Time:')) {
    const now = new Date()
    const formattedDateTime = `Date and Time: ${now.getMonth() + 1}/${now.getDate()}/${now.getFullYear()} @ ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}\n`

    form.value[field] = (formattedDateTime + currentValue) as never
  }
}

const generatePdf = () => {
  if (createdDocumentId.value) {
    // Use the full URL from your API configuration
    const baseURL = 'http://localhost/DMS10/r10api'
    const url = `${baseURL}/dms/documents/print/${createdDocumentId.value}`
    window.open(url, '_blank')
  } else {
    console.error('No document ID available for printing.')
  }
}

watch(
  form.value,
  () => {
    Object.keys(validation).forEach((key) => {
      if (validation[key as keyof ValidationState] && form.value[key as keyof FormData]) {
        validation[key as keyof ValidationState] = ''
      }
    })
  },
  { deep: true },
)

watch(
  () => form.value.noComplianceRequired,
  (newValue) => {
    if (newValue) {
      form.value.instructionType = ''
    }
  },
)

watch(
  () => form.value.instructionType,
  (newValue) => {
    if (newValue) {
      form.value.noComplianceRequired = false
    }
  },
)

// Optional: You can keep these lists here or move them to a separate constants file if used elsewhere.
const redInstructionsList = [
  'For Dissemination',
  'For Compliance',
  'For Discussion',
  'For Appropriate Action',
  'For Record/File/Reference',
  'For Review/Evaluation/Recommendation',
]

const finalActionOffices = [
  'Admin Division',
  'CDD',
  'Finance Division',
  'ED',
  'Legal Division',
  'LPDD',
  'PMD',
  'SMD',
  'RSCIG',
  'OARDTS-Task Force',
]

const reRoutedOffices = [
  'ADMIN DIVISION',
  'RSCIG',
  'SMD',
  'FINANCE DIVISION',
  'CDD',
  'OARDTS-Task Force',
  'LEGAL DIVISION',
  'ED',
  'PMD',
  'LPDD',
]
</script>
<template>
  <Dialog
    :is-open="isOpen"
    type="drawer"
    title="Incoming Documents"
    position="bottom"
    :close-on-overlay-click="false"
    @close="handleClose"
    class="!h-screen"
    z-index="z-[10000]"
  >
    <template #title-actions>
      <div v-if="!formSubmitted" class="flex items-center space-x-2">
        <button
          type="submit"
          form="document-form"
          class="relative flex items-center justify-start p-2 rounded-full text-gray-500 hover: group transition-all duration-300 ease-in-out"
          :disabled="isLoading"
        >
          <span
            class="absolute left-1/2 -translate-x-1/3 top-8 left-full mt-2 hidden group-hover:block px-2 py-1 bg-gray-700 text-white text-xs rounded-md shadow-md whitespace-nowrap z-50"
            >Save Incoming Documents</span
          >
          <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24">
            <path
              fill="currentColor"
              d="M5 21h14a2 2 0 0 0 2-2V8a1 1 0 0 0-.29-.71l-4-4A1 1 0 0 0 16 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2m10-2H9v-5h6zM13 7h-2V5h2zM5 5h2v4h8V5h.59L19 8.41V19h-2v-5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v5H5z"
            />
          </svg>
        </button>
      </div>
      <div v-else class="flex items-center space-x-2">
        <Button
          type="button"
          variant="ghost"
          @click="generatePdf"
          class="w-full sm:w-auto sm:order-2 hover:bg-gray-200 text-gray-800 outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
        >
          <PrinterIcon class="w-5 h-5 mr-2" />
          <span>Click Here to Print</span>
        </Button>
      </div>
    </template>
    <div class="p-3 sm:p-4 md:p-6 overflow-y-auto max-h-[85vh] sm:max-h-[82vh] flex-1 bg-white">
      <form
        @submit.prevent="submitForm"
        id="document-form"
        ref="formRef"
        class="space-y-4 md:space-y-6"
      >
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">
              Receiving Office:
            </label>
            <input
              type="text"
              v-model="form.receivingOffice"
              readonly
              class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed"
            />
          </div>
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700"> Document No: </label>
            <input
              type="text"
              v-model="form.documentNo"
              readonly
              class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed"
            />
          </div>
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">Date Received:</label>
            <div :class="{ 'border-red-500 border rounded': validation.dateReceived }">
              <DatePicker v-model="form.dateReceived" id="dateReceived" />
            </div>
            <p v-if="validation.dateReceived" class="text-red-500 text-xs mt-1">
              {{ validation.dateReceived }}
            </p>
          </div>
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">Time Received:</label>
            <input
              type="time"
              v-model="form.timeReceived"
              class="w-full border h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
              :class="{ 'border-red-500': validation.timeReceived }"
            />
            <p v-if="validation.timeReceived" class="text-red-500 text-xs mt-1">
              {{ validation.timeReceived }}
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700"
              >Document Deadline:</label
            >
            <DatePicker v-model="form.documentDeadline" id="documentDeadline" />
          </div>

          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">ARTA Deadline:</label>
            <input
              type="text"
              :value="artaDeadline"
              readonly
              class="w-full border-b border-gray-400 bg-gray-50 outline-none py-1 text-xs sm:text-sm cursor-not-allowed text-center"
              :class="{
                'text-red-600 font-medium': artaDeadline === 'Not Applicable',
                'text-gray-600 font-medium': artaDeadline && artaDeadline !== 'Not Applicable',
              }"
            />
          </div>

          <div class="sm:col-span-2 lg:col-span-1 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div
                class="border border-gray-300 rounded p-2"
                :class="{ 'border-red-500': validation.documentClassification }"
              >
                <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                  >Document Classification:</label
                >
                <div class="flex flex-col space-y-2">
                  <label class="flex items-center">
                    <input
                      type="radio"
                      name="docClass"
                      value="confidential"
                      v-model="form.documentClassification"
                      class="mr-2 accent-red-500"
                    />
                    <span class="text-xs sm:text-sm">Confidential</span>
                  </label>
                  <label class="flex items-center">
                    <input
                      type="radio"
                      name="docClass"
                      value="general"
                      v-model="form.documentClassification"
                      class="mr-2 accent-red-500"
                    />
                    <span class="text-xs sm:text-sm">General Circulation</span>
                  </label>
                  <p v-if="validation.documentClassification" class="text-red-500 text-xs mt-1">
                    {{ validation.documentClassification }}
                  </p>
                </div>
              </div>

              <div
                class="border border-gray-300 rounded p-2"
                :class="{
                  'border-red-500': validation.originalDocument,
                  'border-gray-400': !validation.originalDocument,
                }"
              >
                <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                  >ORIGINAL DOCUMENT:</label
                >
                <div class="flex flex-col space-y-2">
                  <button
                    type="button"
                    @click="triggerFileUpload"
                    class="bg-teal-500 text-white px-3 py-1.5 rounded text-xs hover:bg-teal-600 transition-colors w-full"
                  >
                    Upload File
                  </button>

                  <span class="text-xs text-gray-500 truncate text-center">
                    {{ uploadedFileName || 'No file selected' }}
                  </span>
                  <input
                    ref="uploadFileRef"
                    type="file"
                    class="hidden"
                    accept=".pdf,application/pdf"
                    @change="handleFileChange"
                  />
                  <p v-if="validation.originalDocument" class="text-red-500 text-xs mt-1">
                    {{ validation.originalDocument }}
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="order-2 lg:order-1">
            <div
              class="relative border border-gray-400 p-3 min-h-[180px] sm:min-h-[270px]"
              :class="{ 'border-red-500': validation.subject }"
            >
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700"
                >SUBJECT:</label
              >
              <textarea
                v-model="form.subject"
                @input="handleSubjectInput"
                @focus="showSuggestions = true"
                @blur="handleSuggestionBlur"
                class="w-full h-full p-1 focus-within:ring-1 mt-6 sm:mt-7 text-xs sm:text-sm resize-none"
                rows="10"
              ></textarea>
              <p v-if="validation.subject" class="text-red-500 text-xs mt-1">
                {{ validation.subject }}
              </p>
              <div
                v-if="showSuggestions && subjectSuggestions.length > 0"
                class="absolute z-50 w-full bg-white border rounded-md shadow-lg max-h-48 overflow-y-auto divide-y divide-gray-100"
              >
                <div
                  v-for="suggestion in subjectSuggestions"
                  :key="suggestion"
                  @mousedown.prevent="selectSuggestion(suggestion)"
                  class="p-2 hover:bg-gray-100 cursor-pointer text-sm transition-colors duration-150 ease-in-out"
                >
                  {{ suggestion }}
                </div>
              </div>

              <!-- Loading indicator -->
              <div
                v-if="isLoadingSuggestions"
                class="absolute right-2 top-2 animate-spin text-gray-400"
              >
                <svg class="w-4 h-4" viewBox="0 0 24 24">
                  <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                    fill="none"
                  />
                  <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                  />
                </svg>
              </div>
            </div>
          </div>

          <div class="order-1 lg:order-2 flex flex-col space-y-3">
            <div
              class="relative border p-3 min-h-[80px] flex-1"
              :class="{
                'border-red-500': validation.senderName,
                'border-gray-400': !validation.senderName,
              }"
            >
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">
                NAME OF SENDER AND ADDRESS/OFFICE:
              </label>
              <textarea
                v-model="form.senderName"
                class="w-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm mt-6 sm:mt-7"
                rows="3"
              ></textarea>
              <p v-if="validation.senderName" class="text-red-500 text-xs mt-1">
                {{ validation.senderName }}
              </p>
            </div>

            <!-- Update the ORED date/time section -->
            <!-- Update the ORED date/time section -->
            <div
              class="border border-gray-400 p-3"
              :class="{
                'opacity-50': !canEditOredFields,
                'border-red-500':
                  validation.dateTimeReceivedByOredOrHea || validation.timeReceivedByOredOrHea,
              }"
            >
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY ORED/HEA:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <div class="flex-1">
                  <div
                    :class="{
                      'border-red-500 border rounded': validation.dateTimeReceivedByOredOrHea,
                    }"
                  >
                    <DatePicker
                      v-model="form.dateTimeReceivedByOredOrHea"
                      id="dateTimeReceivedByOredOrHea"
                      class="flex-1 disabled:opacity-50 disabled:cursor-not-allowed"
                      :class="{ 'cursor-not-allowed': !canEditOredFields }"
                      :disabled="!canEditOredFields"
                    />
                  </div>
                  <p
                    v-if="validation.dateTimeReceivedByOredOrHea"
                    class="text-red-500 text-xs mt-1"
                  >
                    {{ validation.dateTimeReceivedByOredOrHea }}
                  </p>
                </div>
                <div class="flex-1">
                  <input
                    type="time"
                    v-model="form.timeReceivedByOredOrHea"
                    class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                    :class="{
                      'cursor-not-allowed': !canEditOredFields,
                      'border-red-500': validation.timeReceivedByOredOrHea,
                    }"
                    :disabled="!canEditOredFields"
                  />
                  <p v-if="validation.timeReceivedByOredOrHea" class="text-red-500 text-xs mt-1">
                    {{ validation.timeReceivedByOredOrHea }}
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="order-1">
            <div
              class="border border-gray-400 p-3 min-h-[270px] sm:min-h-[320px]"
              :class="{
                'opacity-50': !canEditOredFields,
                'border-red-500': validation.remarksFromOredOrHea,
              }"
            >
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                REMARKS FROM THE ORED/HEA:
              </label>
              <textarea
                v-model="form.remarksFromOredOrHea"
                class="w-full h-full p-1 focus-within:ring-1 focus-within:ring-teal-500 resize-none text-xs sm:text-sm"
                rows="10"
                data-field="remarksFromOredOrHea"
                @focus="addDateTimeStamp"
                :class="{ 'cursor-not-allowed': !canEditOredFields }"
                :disabled="!canEditOredFields"
              ></textarea>
              <p v-if="validation.remarksFromOredOrHea" class="text-red-500 text-xs mt-1">
                {{ validation.remarksFromOredOrHea }}
              </p>
            </div>
          </div>

          <div class="order-2 space-y-3">
            <div
              class="border border-gray-400 p-3 min-h-[140px]"
              :class="{
                'opacity-50 ': !canEditOredFields,
                'border-red-500': validation.referredTo,
              }"
            >
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                >REFERRED TO:</label
              >
              <div class="space-y-2">
                <label class="flex items-center">
                  <input
                    type="checkbox"
                    v-model="form.referredTo"
                    value="ARD MS"
                    class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">ARD MS</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="checkbox"
                    v-model="form.referredTo"
                    value="ARD TS"
                    class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">ARD TS</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="checkbox"
                    v-model="form.referredTo"
                    value="MGB"
                    class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">MGB</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="checkbox"
                    v-model="form.referredTo"
                    value="EMB"
                    class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">EMB</span>
                </label>
                <p v-if="validation.referredTo" class="text-red-500 text-xs mt-1">
                  {{ validation.referredTo }}
                </p>
              </div>
            </div>

            <div class="border border-gray-400 p-10" :class="{ 'opacity-50': !canEditOredFields }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RELEASED TO BUREAUS:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker
                  v-model="form.dateTimeReleasedToBureaus"
                  id="dateTimeReleasedToBureaus"
                  class="flex-1 disabled:opacity-50 disabled:cursor-not-allowed"
                  :class="{ 'cursor-not-allowed': !canEditOredFields }"
                  :disabled="!canEditOredFields"
                  @click="!canEditOredFields && $event.preventDefault()"
                />
                <input
                  type="time"
                  v-model="form.dateTimeReleasedToBureausTime"
                  class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                  :class="{ 'cursor-not-allowed': !canEditOredFields }"
                  :disabled="!canEditOredFields"
                />
              </div>
            </div>
          </div>

          <div class="order-3">
            <div
              class="border border-gray-400 p-3"
              :class="{
                'opacity-50 pointer-events-none': !canEditOredFields,
                'border-red-500': validation.redInstructions || validation.redInstructionsTimestamp,
              }"
            >
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                >RED's INSTRUCTIONS:</label
              >
              <div class="space-y-2 mb-4">
                <label class="flex items-start">
                  <input
                    type="checkbox"
                    v-model="form.redInstructions"
                    value="For Dissemination"
                    class="mr-2 mt-0.5 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">For Dissemination</span>
                </label>
                <label class="flex items-start">
                  <input
                    type="checkbox"
                    v-model="form.redInstructions"
                    value="For Compliance"
                    class="mr-2 mt-0.5 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">For Compliance</span>
                </label>
                <label class="flex items-start">
                  <input
                    type="checkbox"
                    v-model="form.redInstructions"
                    value="For Discussion"
                    class="mr-2 mt-0.5 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">For Discussion</span>
                </label>
                <label class="flex items-start">
                  <input
                    type="checkbox"
                    v-model="form.redInstructions"
                    value="For Appropriate Action"
                    class="mr-2 mt-0.5 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">For Appropriate Action</span>
                </label>
                <label class="flex items-start">
                  <input
                    type="checkbox"
                    v-model="form.redInstructions"
                    value="For Record/File/Reference"
                    class="mr-2 mt-0.5 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">For Record/File/Reference</span>
                </label>
                <label class="flex items-start">
                  <input
                    type="checkbox"
                    v-model="form.redInstructions"
                    value="For Review/Evaluation/Recommendation"
                    class="mr-2 mt-0.5 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields"
                  />
                  <span class="text-xs sm:text-sm">For Review/Evaluation/Recommendation</span>
                </label>
              </div>
              <p v-if="validation.redInstructions" class="text-red-500 text-xs mt-1">
                {{ validation.redInstructions }}
              </p>
              <textarea
                v-model="form.redInstructionsTimestamp"
                placeholder="Input box for RED's instructions"
                class="w-full border border-gray-400 p-2 text-xs sm:text-sm focus-within:ring-1 focus-within:ring-teal-500 resize-none min-h-[80px]"
                :class="{
                  'cursor-not-allowed': !canEditOredFields,
                  'border-red-500': validation.redInstructionsTimestamp,
                }"
                data-field="redInstructionsTimestamp"
                @focus="addDateTimeStamp"
                :disabled="!canEditOredFields"
              ></textarea>
              <p v-if="validation.redInstructionsTimestamp" class="text-red-500 text-xs mt-1">
                {{ validation.redInstructionsTimestamp }}
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3 opacity-50">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY OARD
            </label>
            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
              <DatePicker
                v-model="form.dateTimeReceivedByOard"
                id="dateTimeReceivedByOard"
                class="flex-1 cursor-not-allowed"
                disabled
              />
              <input
                type="time"
                v-model="form.dateTimeReceivedByOardTime"
                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm cursor-not-allowed bg-gray-100"
                disabled
              />
            </div>
          </div>
          <div class="border border-gray-400 p-3 opacity-50">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY FINAL ACTION OFFICE:
            </label>

            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
              <DatePicker
                v-model="form.dateTimeReceivedByFinalAction"
                id="dateTimeReceivedByFinalAction"
                class="flex-1 cursor-not-allowed"
                disabled
              />
              <input
                type="time"
                v-model="form.dateTimeReceivedByFinalActionTime"
                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 cursor-not-allowed text-center outline-none px-3 py-1 text-xs sm:text-sm"
                disabled
              />
            </div>
            <input
              type="checkbox"
              v-model="form.noComplianceRequired"
              value="No Compliance Required"
              class="flex-shrink-0 cursor-not-allowed"
              disabled
            />
            <label class="text-xs sm:text-sm font-medium text-gray-700 ml-2 cursor-not-allowed">
              No Compliance Required:
            </label>
          </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3 opacity-50">
            <div class="p-2 sm:p-4">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-3"
                >FINAL ACTION OFFICE:</label
              >
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="ADMIN DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">ADMIN DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="FINANCE DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">FINANCE DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="LEGAL DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">LEGAL DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="PMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">PMD</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="RSCIG"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">RSCIG</span>
                  </label>
                </div>
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="CDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">CDD</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="ED"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">ED</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="LPDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">LPDD</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="SMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">SMD</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.finalActionOffice"
                      value="OARDTS-Task Force"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs">OARDTS-Task Force</span>
                  </label>
                </div>
              </div>
            </div>
          </div>
          <div class="space-y-3">
            <div class="border border-gray-400 p-3 min-h-[160px] opacity-50">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                INSTRUCTIONS FOR FINAL ACTION OFFICE:
              </label>
              <textarea
                v-model="form.instructionsForFinalAction"
                class="w-full h-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm cursor-not-allowed"
                rows="5"
                data-field="instructionsForFinalAction"
                @focus="addDateTimeStamp"
                disabled
              ></textarea>
            </div>

            <div class="border border-gray-400 p-3 opacity-50">
              <div
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2 text-xs"
              >
                <label class="flex items-center">
                  <input
                    type="radio"
                    name="instructionType"
                    value="Simple"
                    v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed"
                    disabled
                  />
                  <span class="truncate">Simple</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="radio"
                    name="instructionType"
                    value="Complex"
                    v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed"
                    disabled
                  />
                  <span class="truncate">Complex</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="radio"
                    name="instructionType"
                    value="Highly Technical"
                    v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed"
                    disabled
                  />
                  <span class="truncate">Highly Technical</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="radio"
                    name="instructionType"
                    value="Hotline"
                    v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed"
                    disabled
                  />
                  <span class="truncate">Hotline</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="radio"
                    name="instructionType"
                    value="Legal Concern"
                    v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed"
                    disabled
                  />
                  <span class="truncate">Legal Concern</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="space-y-4">
            <div class="border border-gray-400 p-3 min-h-[120px] opacity-50">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                >ARD's INSTRUCTIONS:</label
              >
              <textarea
                v-model="form.ardInstructions"
                class="w-full h-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm cursor-not-allowed"
                rows="5"
                data-field="ardInstructions"
                disabled
              ></textarea>
            </div>

            <div class="border border-gray-400 p-[18px] opacity-50">
              <div class="block text-xs sm:text-sm font-medium text-black-700 mb-2">
                ROUTE OF DOCUMENT FOR APPROVAL:
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3">
                <div class="col-span-4 text-sm">DATE & TIME RECEIVED BY OARD:</div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.routeForApproval.dateTimeReceivedByOard"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input
                      type="time"
                      v-model="form.routeForApproval.timeReceivedByOard"
                      class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                      disabled
                    />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2">
                <div class="col-span-4 text-sm italic pl-4">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.dateReturnedToActionOfficeForRevision"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4">
                <div class="col-span-4 text-sm italic pl-4">
                  DATE RECEIVED BY OARD AFTER REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.dateReceivedByOardAfterRevision"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3">
                <div class="col-span-4 text-sm">DATE & TIME RECEIVED BY ORED:</div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.routeForApproval.dateTimeReceivedByOred"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input
                      type="time"
                      v-model="form.routeForApproval.timeReceivedByOred"
                      class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                      disabled
                    />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2">
                <div class="col-span-4 text-sm italic pl-4">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.dateReturnedToActionOfficeForRevision2"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4">
                <div class="col-span-4 text-sm italic pl-4">
                  DATE RECEIVED BY ORED AFTER REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.dateReceivedByOredAfterRevision"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2">
                <div class="col-span-4 text-sm">
                  DATE & TIME RELEASED TO ACTION OFFICE (APPROVED):
                </div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker
                      v-model="form.routeForApproval.dateTimeReleasedToActionOffice"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed"
                      disabled
                    />
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input
                      type="time"
                      v-model="form.routeForApproval.timeReleasedToActionOffice"
                      class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                      disabled
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="space-y-5">
            <div class="border border-gray-400 p-3 opacity-50">
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700"
                  >DATE AND TIME DOCUMENT RE-ROUTED TO:</label
                >
                <div class="flex space-x-4">
                  <DatePicker
                    v-model="form.dateTimeDocumentRerouted"
                    id="dateTimeDocumentRerouted"
                    class="flex-1 cursor-not-allowed"
                    disabled
                  />
                  <input
                    type="time"
                    v-model="form.dateTimeDocumentReroutedTime"
                    class="flex-1 border border-gray-400 h-[41px] cursor-not-allowed rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-sm mb-4 h-9"
                    disabled
                  />
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="ADMIN DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">ADMIN DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="FINANCE DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">FINANCE DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="LEGAL DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">LEGAL DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="PMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">PMD</span>
                  </label>
                </div>
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="RSCIG"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">RSCIG</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="CDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">CDD</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="ED"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">ED</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="LPDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">LPDD</span>
                  </label>
                </div>
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="SMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">SMD</span>
                  </label>
                  <label class="flex items-start">
                    <input
                      type="checkbox"
                      v-model="form.reRoutedTo"
                      value="OARDTS-Task Force"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed"
                      disabled
                    />
                    <span class="text-xs sm:text-sm">OARDTS-Task Force</span>
                  </label>
                </div>
              </div>
            </div>

            <div class="border border-gray-400 p-3 opacity-50">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY RE-ROUTED OFFICE:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker
                  v-model="form.dateTimeReceivedByReroutedOffice"
                  id="dateTimeReceivedByReroutedOffice"
                  class="flex-1 cursor-not-allowed"
                  disabled
                />
                <input
                  type="time"
                  v-model="form.dateTimeReceivedByReroutedOfficeTime"
                  class="flex-1 border border-gray-400 h-[41px] cursor-not-allowed rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-xs sm:text-sm"
                  disabled
                />
              </div>
            </div>

            <div class="border border-gray-400 p-3 opacity-50">
              <div class="space-y-3">
                <label class="block text-xs sm:text-sm font-medium text-gray-700">
                  UPLOADING OF FINAL ACTION:
                </label>
                <div>
                  <button
                    type="button"
                    @click="triggerFinalActionUpload"
                    class="bg-teal-500 text-white px-3 py-2 rounded text-xs hover:bg-teal-600 transition-colors w-full cursor-not-allowed sm:w-auto"
                    disabled
                  >
                    Upload File
                  </button>
                  <span class="text-xs text-gray-500 truncate">
                    {{ uploadedFinalActionFileName || 'No file selected' }}
                  </span>
                  <input
                    ref="uploadFinalActionRef"
                    type="file"
                    class="hidden"
                    accept=".pdf,application/pdf"
                    @change="handleFileChange"
                  />
                </div>

                <div
                  class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2 sm:items-center"
                >
                  <label for="dateReleased" class="text-xs sm:text-sm font-medium"
                    >DATE RELEASED:</label
                  >
                  <DatePicker
                    v-model="form.uploadingFinalAction.dateReleased"
                    id="dateReleased"
                    class="flex-1 sm:w-auto cursor-not-allowed"
                    disabled
                  />
                </div>

                <div>
                  <label class="block text-xs mb-2">MODE:</label>
                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    <label class="flex items-center">
                      <input
                        type="checkbox"
                        v-model="form.uploadingFinalAction.mode"
                        value="Email"
                        class="mr-2 flex-shrink-0 cursor-not-allowed"
                        disabled
                      />
                      <span class="text-xs sm:text-sm">Email</span>
                    </label>
                    <label class="flex items-center">
                      <input
                        type="checkbox"
                        v-model="form.uploadingFinalAction.mode"
                        value="Hand-Carry"
                        class="mr-2 flex-shrink-0 cursor-not-allowed"
                        disabled
                      />
                      <span class="text-xs sm:text-sm">Hand-Carry</span>
                    </label>
                    <label class="flex items-center">
                      <input
                        type="checkbox"
                        v-model="form.uploadingFinalAction.mode"
                        value="Postal Services"
                        class="mr-2 flex-shrink-0 cursor-not-allowed"
                        disabled
                      />
                      <span class="text-xs sm:text-sm">Postal Services</span>
                    </label>
                    <label class="flex items-center">
                      <input
                        type="checkbox"
                        v-model="form.uploadingFinalAction.mode"
                        value="Courier"
                        class="mr-2 flex-shrink-0 cursor-not-allowed"
                        disabled
                      />
                      <span class="text-xs sm:text-sm">Courier</span>
                    </label>
                    <label class="flex items-center">
                      <input
                        type="checkbox"
                        v-model="form.uploadingFinalAction.mode"
                        value="Fax"
                        class="mr-2 flex-shrink-0 cursor-not-allowed"
                        disabled
                      />
                      <span class="text-xs sm:text-sm">Fax</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>

    <Dialog
      :is-open="showConfirmClose"
      type="modal"
      title="Confirm Close"
      description="Are you sure you want to close this form? Any unsaved changes will be lost."
      @close="cancelClose"
      z-index="z-[10001]"
    >
      <div class="mt-4 flex justify-end space-x-2">
        <Button @click="cancelClose" variant="danger">Cancel</Button>
        <Button @click="confirmClose" variant="success">Close</Button>
      </div>
    </Dialog>
  </Dialog>
</template>

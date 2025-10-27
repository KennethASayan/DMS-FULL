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
  dateTimeReceivedByOredOrHea: null,
  timeReceivedByOredOrHea: '',
  remarksFromOredOrHea: '',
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
  documentClassification: '',
  originalDocument: '',
  subject: '',
  senderName: '',
  redInstructions: '',
  redInstructionsTimestamp: '',
  timeReceivedByOredOrHea: '',
  remarksFromOredOrHea: '',
  referredTo: '',
  finalActionOffice: '',
  instructionsForFinalAction: '',
  instructionType: '',
  dateTimeReceivedByOredOrHea: '',
  dateTimeReleasedToBureaus: '',
  dateTimeReleasedToBureausTime: '',
  dateTimeReceivedByOard: '',
  timeReceivedByOard: '',
  ardInstructions: '',
  dateTimeReceivedByFinalAction: '',
  timeReceivedByFinalAction: '',
  dateTimeReceivedByReroutedOffice: '',
  dateTimeReceivedByReroutedOfficeTime: '',
  dateTimeDocumentRerouted: '',
  dateTimeDocumentReroutedTime: '',
  dateTimeReceivedByOardApproval: '',
  timeReceivedByOardApproval: '',
  dateReceivedByOardAfterRevision: '',
  oardDateReturnedForRevision: '',
  dateTimeReceivedByOred: '',
  timeReceivedByOred: '',
  oredDateReturnedForRevision: '',
  dateReceivedByOredAfterRevision: '',
  dateTimeReleasedToActionOffice: '',
  timeReleasedToActionOffice: '',
  // 🔥 NEW: Upload Final Action validation fields
  uploadFinalActionDocument: '',
  uploadDateReleased: '',
  uploadModeOfRelease: '',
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

// 🎯 NEW: Authorization computed properties
const authorizedCreators = ['ORED', 'RECORDS UNIT']

const canCreateDocument = computed(() => {
  const office = form.value.receivingOffice?.toUpperCase()
  return authorizedCreators.includes(office)
})

const isOred = computed(() => {
  return form.value.receivingOffice.toUpperCase() === 'ORED'
})

const isRecordsUnit = computed(() => {
  return form.value.receivingOffice.toUpperCase() === 'RECORDS UNIT'
})

const canEditOredFields = computed(() => {
  return isOred.value
})

const canEditCommonFields = computed(() => {
  // Only ORED and Records Unit can edit common fields during creation
  return canCreateDocument.value
})
const isInternalRoutingSelected = computed(() => {
  const referred = form.value.referredTo;
  // Offices that indicate internal routing and are mutually exclusive with MGB/EMB
  return referred.includes('ARD MS') || referred.includes('ARD TS') || referred.includes('RSCIG');
});

// The final condition for enabling/disabling the fields:
// Only enabled if ORED is editing AND a closing office (MGB/EMB) is selected.
const shouldReleaseToBureausBeDisabled = computed(() => {
  return !canEditOredFields.value || !isClosingOfficeSelected.value;
});


const isClosingOfficeSelected = computed(() => {
  return form.value.referredTo.includes('MGB') || form.value.referredTo.includes('EMB')
})

// 💡 NEW LOGIC: RSCIG Bypass Check
const isRscigBypass = computed(() => {
  const referred = form.value.referredTo;
  // Bypass if RSCIG is the only relevant non-closing action office selected.
  // Note: This needs to be coordinated with the backend logic for data integrity.
  const isRscigSelected = referred.includes('RSCIG');
  const isArdMsSelected = referred.includes('ARD MS');
  const isArdTsSelected = referred.includes('ARD TS');

  return isRscigSelected && !isArdMsSelected && !isArdTsSelected;
});

// 💡 NEW LOGIC: Determines if the OARD section fields should be disabled/bypassed
const isOardRoutingBypassed = computed(() => {
  return isRscigBypass.value;
});

// 💡 NEW LOGIC: Determines if the Final Action fields should be enabled
const isFinalActionFieldsEnabled = computed(() => {
  // If RSCIG bypass is active, the Final Action Completion fields are enabled.
  return isRscigBypass.value;
});

// Add these methods
// IncomingDocumentDrawer.vue (~ line 209)

// Add a new reactive state to hold the error message from the live check
const liveSubjectError = ref('')

const handleSubjectInput = (event) => {
  const query = event.target.value.trim()
  liveSubjectError.value = '' // Clear previous live error

  if (debounceTimeout.value) clearTimeout(debounceTimeout.value)

  debounceTimeout.value = setTimeout(async () => {
    if (query.length >= 3) {
      isLoadingSuggestions.value = true
      try {
        const response = await apiClient.get('/dms/subject-suggestions', {
          params: { query },
        })
        subjectSuggestions.value = response.data

        // 🔥 NEW LIVE DUPLICATE CHECK LOGIC
        const isDuplicate = response.data.some(
          (suggestion) => suggestion.toLowerCase() === query.toLowerCase()
        )

        if (isDuplicate) {
          liveSubjectError.value = 'A document with this subject already exists. Please use a unique subject.'
        }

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
  form.value = {
    ...initialFormState,
    receivingOffice: fetchedOffice.value,
    documentNo: fetchedDocNumber.value,
  }

  Object.keys(validation).forEach((key) => {
    validation[key as keyof ValidationState] = ''
  })

  if (uploadFileRef.value) {
    uploadFileRef.value.value = ''
  }
  uploadedFileName.value = ''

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

// Replace the artaDeadline computed property with this:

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

// Add a new computed property for the database format:
const artaDeadlineForDb = computed(() => {
  if (form.value.documentDeadline) {
    return 'Not Applicable'
  }
  if (form.value.dateReceived) {
    try {
      const receivedDate = new Date(form.value.dateReceived)
      const artaDate = addBusinessDays(receivedDate, 5)
      // Return in YYYY-MM-DD format
      return artaDate.toISOString().split('T')[0]
    } catch (error) {
      console.error('Error calculating ARTA deadline:', error)
    }
  }
  return ''
})

watch(
  () => artaDeadlineForDb.value,
  (newValue) => {
    form.value.artaDeadline = newValue
  },
  { immediate: true },
)


watch(
  () => form.value.referredTo,
  (newReferredTo) => {
    const isReferredToMGBOrEMB = newReferredTo.includes('MGB') || newReferredTo.includes('EMB');

    // Offices that cannot be selected with MGB/EMB
    const internalOffices = ['ARD MS', 'ARD TS', 'RSCIG'];

    // 2. ENFORCEMENT OF MUTUAL EXCLUSION
    if (isReferredToMGBOrEMB) {
      // If MGB or EMB is selected, filter out any conflicting internal offices.
      const filteredOffices = newReferredTo.filter((office: string) =>
        !internalOffices.includes(office)
      );
      // Only update if changes were made to prevent infinite loops if MGB/EMB was the only selection.
      if (filteredOffices.length !== newReferredTo.length) {
        form.value.referredTo = filteredOffices;
      }

    } else {
      // If MGB/EMB is NOT selected, check if any internal office IS selected.
      const hasInternalOffice = newReferredTo.some((office: string) =>
        internalOffices.includes(office)
      );

      if (hasInternalOffice) {
        // If an internal office is selected, ensure MGB and EMB are completely removed.
        const filteredOffices = newReferredTo.filter(
          (office: string) => office !== 'MGB' && office !== 'EMB'
        );
        // Only update if changes were made.
        if (filteredOffices.length !== newReferredTo.length) {
          form.value.referredTo = filteredOffices;
        }
      }
    }

    // 3. ORED LOGIC FOR CLOSURE DATE/TIME (Your original code)
    if (isOred.value) {
      if (isReferredToMGBOrEMB) {
        const now = new Date();
        // Auto-fill date/time on selection for closure
        if (!form.value.dateTimeReleasedToBureaus) {
          form.value.dateTimeReleasedToBureaus = now;
        }
        if (!form.value.dateTimeReleasedToBureausTime) {
          const hours = String(now.getHours()).padStart(2, '0');
          const minutes = String(now.getMinutes()).padStart(2, '0');
          form.value.dateTimeReleasedToBureausTime = `${hours}:${minutes}`;
        }
      } else {
        // Clear date/time if MGB/EMB is removed
        form.value.dateTimeReleasedToBureaus = null;
        form.value.dateTimeReleasedToBureausTime = '';
      }
    }

    // 💡 NEW LOGIC: Clear OARD Routing fields if RSCIG bypass is active
    if (isRscigBypass.value) {
      form.value.dateTimeReceivedByOard = null;
      form.value.dateTimeReceivedByOardTime = '';
      form.value.finalActionOffice = [];
      form.value.ardInstructions = '';
    } else {
      // Clear Final Action Completion fields if RSCIG bypass is inactive
      // This prevents accidentally saving conflicting data if the user switches routing types
      form.value.dateTimeReceivedByFinalAction = null;
      form.value.dateTimeReceivedByFinalActionTime = '';
      form.value.noComplianceRequired = false;
      form.value.instructionsForFinalAction = '';
      form.value.instructionType = '';
    }

  },
  { deep: true }
);


const validateForm = () => {
  let isValid = true
  // Clear all existing validation messages at the start
  Object.keys(validation).forEach((key) => {
    validation[key as keyof ValidationState] = ''
  })

  // 🔥 NEW LOGIC: Check if the live input check flagged a duplicate subject
  // Note: 'liveSubjectError' must be defined as a ref in your script setup.
  if (liveSubjectError.value) {
    validation.subject = liveSubjectError.value // Copy live error to the validation state
    isValid = false
  }

  const requiredFields: (keyof FormData)[] = [
    'dateReceived',
    'timeReceived',
    'documentClassification',
    'subject',
    'senderName',
  ]

  if (canEditOredFields.value) {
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

    if (!form.value.referredTo || form.value.referredTo.length === 0) {
      validation.referredTo = 'Please select at least one office to refer to.'
      isValid = false
    }

    if (!form.value.redInstructions || form.value.redInstructions.length === 0) {
      validation.redInstructions = 'Please select at least one RED instruction.'
      isValid = false
    }

    if (!form.value.redInstructionsTimestamp) {
      validation.redInstructionsTimestamp = "RED's instructions remarks are required."
      isValid = false
    }

    const isReferredToMGBOrEMB =
      form.value.referredTo.includes('MGB') || form.value.referredTo.includes('EMB')
    if (isReferredToMGBOrEMB) {
      if (!form.value.dateTimeReleasedToBureaus) {
        validation.dateTimeReleasedToBureaus = 'Date is required for closure.'
        isValid = false
      }
      if (!form.value.dateTimeReleasedToBureausTime) {
        validation.dateTimeReleasedToBureausTime = 'Time is required for closure.'
        isValid = false
      }
    }
  }

  if (!uploadFileRef.value?.files?.[0]) {
    validation.originalDocument = 'This field is required.'
    isValid = false
  }

  requiredFields.forEach((field) => {
    const value = form.value[field]
    // Skip empty validation for 'subject' if it already has a duplicate error,
    // which is more specific.
    if (field === 'subject' && validation.subject) {
      return;
    }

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

const submitForm = async () => {
  // 🎯 Check authorization before validation
  if (!canCreateDocument.value) {
    toast.addToast({
      title: 'Unauthorized',
      description: 'Only Records Unit and ORED can create new incoming documents.',
      type: 'error',
    })
    return
  }

  if (!validateForm()) {
    console.error('Form validation failed.')
    return
  }

  isLoading.value = true

  try {
    const formData = new FormData()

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

    Object.entries(commonFields).forEach(([key, value]) => {
      if (value) {
        formData.append(key, value)
      }
    })

    if (canEditOredFields.value) {
      if (form.value.dateTimeReceivedByOredOrHea) {
        formData.append(
          'dateReceivedByOredOrHea',
          formatDate(form.value.dateTimeReceivedByOredOrHea),
        )
        formData.append('timeReceivedByOredOrHea', form.value.timeReceivedByOredOrHea || '')
      }

      if (form.value.dateTimeReleasedToBureaus) {
        formData.append(
          'date_released_to_bureaus',
          formatDate(form.value.dateTimeReleasedToBureaus),
        )
      }
      if (form.value.dateTimeReleasedToBureausTime) {
        formData.append('time_released_to_bureaus', form.value.dateTimeReleasedToBureausTime)
      }

      formData.append('remarksFromOredOrHea', form.value.remarksFromOredOrHea || '')
      formData.append('referredTo', JSON.stringify(form.value.referredTo || []))
      formData.append('redInstructions', JSON.stringify(form.value.redInstructions || []))
      formData.append('redInstructionsRemark', form.value.redInstructionsTimestamp || '')
    }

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

      toast.addToast({
        title: 'Success!',
        description: 'Document successfully created.',
        type: 'success',
      })
    }
  } catch (error: any) { // Changed 'error' to 'error: any' for better type inference
    console.error('Form submission error:', error.response?.data || error)

    const errorData = error.response?.data;
    let hasInlineError = false;

    // --- FIX: Logic to handle server-side validation errors (like duplicate subject) ---
    if (errorData?.errors) {
      // Clear old validation errors before mapping new ones
      Object.keys(validation).forEach((key) => {
        validation[key as keyof ValidationState] = '';
      });

      // Map server errors back to the validation state
      Object.keys(errorData.errors).forEach((key) => {
        // Check if the validation key exists in our reactive state (like 'subject')
        // and has errors
        if (key in validation && errorData.errors[key].length > 0) {
          validation[key as keyof ValidationState] = errorData.errors[key][0];
          hasInlineError = true;
        }
      });

      // If inline errors were found, scroll to the first one and stop.
      if (hasInlineError) {
        const firstErrorKey = Object.keys(validation).find(
          (key) => validation[key as keyof ValidationState]
        );
        if (firstErrorKey) {
          // Find element by id/name/data-field to scroll to the error
          const el = document.querySelector(
            `#${firstErrorKey}, [name*="${firstErrorKey}"], [data-field*="${firstErrorKey}"]`
          );
          if (el) {
            // Get the nearest scrollable container (e.g., the drawer body)
            const scrollContainer = document.querySelector('.max-h-[85vh]');
            if (scrollContainer) {
              // Scroll the container to show the element
              el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
          }
        }
        return; // Exit here if inline errors were displayed
      }
    }
    // --- END FIX ---

    // Fallback to generic toast error if no inline errors were mapped or caught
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
  if (canEditCommonFields.value) {
    uploadFileRef.value?.click()
  }
}

const uploadedFileName = ref('')
const handleFileChange = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files?.length) {
    const file = input.files[0]

    if (file.type !== 'application/pdf') {
      toast.error(
        'Invalid File Type',
        'Please upload PDF files only',
        3000,
      )
      input.value = ''
      uploadedFileName.value = ''
      return
    }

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
</script>
<template>
  <Dialog :is-open="isOpen" type="drawer" title="Incoming Documents" position="bottom" :close-on-overlay-click="false"
    @close="handleClose" class="!h-screen" z-index="z-[10000]">
    <template #title-actions>
      <div v-if="!formSubmitted" class="flex items-center space-x-2">
        <button type="submit" form="document-form"
          class="relative flex items-center justify-start p-2 rounded-full transition-all duration-300 ease-in-out"
          :class="{
            'text-gray-500 hover:text-teal-600 group': !isLoading && canCreateDocument,
            'text-teal-600 cursor-wait': isLoading,
            'text-gray-400 cursor-not-allowed': !canCreateDocument,
          }" :disabled="isLoading || !canCreateDocument">
          <span v-if="!isLoading && canCreateDocument"
            class="absolute left-1/2 -translate-x-1/3 top-8 left-full mt-2 hidden group-hover:block px-2 py-1 bg-gray-700 text-white text-xs rounded-md shadow-md whitespace-nowrap z-50">Save
            Incoming Documents</span>

          <svg v-if="isLoading" class="w-8 h-8 animate-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
            <path fill="currentColor" d="M12 4V2A10 10 0 0 0 2 12h2a8 8 0 0 1 8-8z" />
          </svg>

          <svg v-else xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24">
            <path fill="currentColor"
              d="M5 21h14a2 2 0 0 0 2-2V8a1 1 0 0 0-.29-.71l-4-4A1 1 0 0 0 16 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2m10-2H9v-5h6zM13 7h-2V5h2zM5 5h2v4h8V5h.59L19 8.41V19h-2v-5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v5H5z" />
          </svg>
        </button>
      </div>
      <div v-else class="flex items-center space-x-2">
        <Button type="button" variant="ghost" @click="generatePdf"
          class="w-full sm:w-auto sm:order-2 hover:bg-gray-200 text-gray-800 outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
          <PrinterIcon class="w-5 h-5 mr-2" />
          <span>Click Here to Print</span>
        </Button>
      </div>
    </template>
    <div class="p-3 sm:p-4 md:p-6 overflow-y-auto max-h-[85vh] sm:max-h-[82vh] flex-1 bg-white">
      <!-- 🎯 AUTHORIZATION WARNING -->
      <div v-if="!canCreateDocument" class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
        <div class="flex">
          <div class="flex-shrink-0">
            <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd"
                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                clip-rule="evenodd" />
            </svg>
          </div>
          <div class="ml-3">
            <p class="text-sm text-yellow-700">
              <strong>Access Restricted:</strong> Only Records Unit and ORED can create new incoming documents. Please
              contact Records Unit or ORED if you need to log a new document.
            </p>
          </div>
        </div>
      </div>
      <form @submit.prevent="submitForm" id="document-form" ref="formRef" class="space-y-4 md:space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">
              Receiving Office:
            </label>
            <input type="text" v-model="form.receivingOffice" readonly
              class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed" />
          </div>
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700"> Document No: </label>
            <input type="text" v-model="form.documentNo" readonly
              class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed" />
          </div>
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">Date Received:</label>
            <div :class="{ 'border-red-500 border rounded': validation.dateReceived }">
              <DatePicker v-model="form.dateReceived" id="dateReceived" :disabled="!canEditCommonFields"
                :class="{ 'cursor-not-allowed': !canEditCommonFields }" />
            </div>
            <p v-if="validation.dateReceived" class="text-red-500 text-xs mt-1">
              {{ validation.dateReceived }}
            </p>
          </div>
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">Time Received:</label>
            <input type="time" v-model="form.timeReceived"
              class="w-full border h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
              :class="{
                'border-red-500': validation.timeReceived,
                'cursor-not-allowed bg-gray-100': !canEditCommonFields
              }" :disabled="!canEditCommonFields" />
            <p v-if="validation.timeReceived" class="text-red-500 text-xs mt-1">
              {{ validation.timeReceived }}
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">Document Deadline:</label>
            <DatePicker v-model="form.documentDeadline" id="documentDeadline" :disabled="!canEditCommonFields"
              :class="{ 'cursor-not-allowed': !canEditCommonFields }" />
          </div>

          <div>
            <label class="block text-xs sm:text-sm font-medium text-gray-700">ARTA Deadline:</label>
            <input type="text" :value="artaDeadline" readonly
              class="w-full border-b border-gray-400 bg-gray-50 outline-none py-1 text-xs sm:text-sm cursor-not-allowed text-center"
              :class="{
                'text-red-600 font-medium': artaDeadline === 'Not Applicable',
                'text-gray-600 font-medium': artaDeadline && artaDeadline !== 'Not Applicable',
              }" />
          </div>

          <div class="sm:col-span-2 lg:col-span-1 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="border border-gray-300 rounded p-2" :class="{
                'border-red-500': validation.documentClassification,
                'opacity-60': !canEditCommonFields
              }">
                <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">Document Classification:</label>
                <div class="flex flex-col space-y-2">
                  <label class="flex items-center">
                    <input type="radio" name="docClass" value="confidential" v-model="form.documentClassification"
                      class="mr-2 accent-red-500" :class="{ 'cursor-not-allowed': !canEditCommonFields }"
                      :disabled="!canEditCommonFields" />
                    <span class="text-xs sm:text-sm">Confidential</span>
                  </label>
                  <label class="flex items-center">
                    <input type="radio" name="docClass" value="general" v-model="form.documentClassification"
                      class="mr-2 accent-red-500" :class="{ 'cursor-not-allowed': !canEditCommonFields }"
                      :disabled="!canEditCommonFields" />
                    <span class="text-xs sm:text-sm">General Circulation</span>
                  </label>
                  <p v-if="validation.documentClassification" class="text-red-500 text-xs mt-1">
                    {{ validation.documentClassification }}
                  </p>
                </div>
              </div>

              <div class="border border-gray-300 rounded p-2" :class="{
                'border-red-500': validation.originalDocument,
                'border-gray-400': !validation.originalDocument,
                'opacity-60': !canEditCommonFields
              }">
                <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">ORIGINAL DOCUMENT:</label>
                <div class="flex flex-col space-y-2">
                  <button type="button" @click="triggerFileUpload"
                    class="bg-teal-500 text-white px-3 py-1.5 rounded text-xs transition-colors w-full" :class="{
                      'hover:bg-teal-600': canEditCommonFields,
                      'cursor-not-allowed bg-gray-400': !canEditCommonFields
                    }" :disabled="!canEditCommonFields">
                    Upload File
                  </button>

                  <span class="text-xs text-gray-500 truncate text-center">
                    {{ uploadedFileName || 'No file selected' }}
                  </span>
                  <input ref="uploadFileRef" type="file" class="hidden" accept=".pdf,application/pdf"
                    @change="handleFileChange" :disabled="!canEditCommonFields" />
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
            <div class="relative border border-gray-400 p-3 min-h-[180px] sm:min-h-[270px]" :class="{
              'border-red-500': validation.subject,
              'opacity-60': !canEditCommonFields
            }">
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">SUBJECT:</label>
              <textarea v-model="form.subject" @input="handleSubjectInput" @focus="showSuggestions = true"
                @blur="handleSuggestionBlur"
                class="w-full h-full p-1 focus-within:ring-1 mt-6 sm:mt-7 text-xs sm:text-sm resize-none"
                :class="{ 'cursor-not-allowed bg-gray-50': !canEditCommonFields }" :disabled="!canEditCommonFields"
                rows="10"></textarea>
              <p v-if="validation.subject" class="text-red-500 text-xs mt-1">
                {{ validation.subject }}
              </p>
              <div v-if="showSuggestions && subjectSuggestions.length > 0 && canEditCommonFields"
                class="absolute z-50 w-full bg-white border rounded-md shadow-lg max-h-48 overflow-y-auto divide-y divide-gray-100">
                <div v-for="suggestion in subjectSuggestions" :key="suggestion"
                  @mousedown.prevent="selectSuggestion(suggestion)"
                  class="p-2 hover:bg-gray-100 cursor-pointer text-sm transition-colors duration-150 ease-in-out">
                  {{ suggestion }}
                </div>
              </div>

              <!-- Loading indicator -->
              <div v-if="isLoadingSuggestions && canEditCommonFields"
                class="absolute right-2 top-2 animate-spin text-gray-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"
                    fill="none" />
                  <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                </svg>
              </div>
            </div>
          </div>

          <div class="order-1 lg:order-2 flex flex-col space-y-3">
            <div class="relative border p-3 min-h-[80px] flex-1" :class="{
              'border-red-500': validation.senderName,
              'border-gray-400': !validation.senderName,
              'opacity-60': !canEditCommonFields
            }">
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">
                NAME OF SENDER AND ADDRESS/OFFICE:
              </label>
              <textarea v-model="form.senderName"
                class="w-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm mt-6 sm:mt-7"
                :class="{ 'cursor-not-allowed bg-gray-50': !canEditCommonFields }" :disabled="!canEditCommonFields"
                rows="3"></textarea>
              <p v-if="validation.senderName" class="text-red-500 text-xs mt-1">
                {{ validation.senderName }}
              </p>
            </div>
            <div class="border border-gray-400 p-3" :class="{
              'opacity-200': !canEditOredFields,
              'border-red-500':
                validation.dateTimeReceivedByOredOrHea || validation.timeReceivedByOredOrHea,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY ORED/HEA:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <div class="flex-1">
                  <div :class="{
                    'border-red-500 border rounded': validation.dateTimeReceivedByOredOrHea,
                  }">
                    <DatePicker v-model="form.dateTimeReceivedByOredOrHea" id="dateTimeReceivedByOredOrHea"
                      class="flex-1 disabled:opacity-200 disabled:cursor-not-allowed"
                      :class="{ 'cursor-not-allowed': !canEditOredFields }" :disabled="!canEditOredFields" />
                  </div>
                  <p v-if="validation.dateTimeReceivedByOredOrHea" class="text-red-500 text-xs mt-1">
                    {{ validation.dateTimeReceivedByOredOrHea }}
                  </p>
                </div>
                <div class="flex-1">
                  <input type="time" v-model="form.timeReceivedByOredOrHea"
                    class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                    :class="{
                      'cursor-not-allowed': !canEditOredFields,
                      'border-red-500': validation.timeReceivedByOredOrHea,
                    }" :disabled="!canEditOredFields" />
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
            <div class="border border-gray-400 p-3 min-h-[270px] sm:min-h-[320px]" :class="{
              'opacity-200': !canEditOredFields,
              'border-red-500': validation.remarksFromOredOrHea,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                REMARKS FROM THE ORED/HEA:
              </label>
              <textarea v-model="form.remarksFromOredOrHea"
                class="w-full h-full p-1 focus-within:ring-1 focus-within:ring-teal-500 resize-none text-xs sm:text-sm"
                rows="10" data-field="remarksFromOredOrHea" @focus="addDateTimeStamp"
                :class="{ 'cursor-not-allowed': !canEditOredFields }" :disabled="!canEditOredFields"></textarea>
              <p v-if="validation.remarksFromOredOrHea" class="text-red-500 text-xs mt-1">
                {{ validation.remarksFromOredOrHea }}
              </p>
            </div>
          </div>

          <div class="order-2 space-y-3">
            <div class="border border-gray-400 p-3 min-h-[140px]" :class="{
              'opacity-200 ': !canEditOredFields,
              'border-red-500': validation.referredTo,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">REFERRED TO:</label>
              <div class="grid grid-cols-3 gap-2">
                <label class="flex items-center">
                  <input type="checkbox" v-model="form.referredTo" value="ARD MS" class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields || isClosingOfficeSelected" />
                  <span class="text-xs sm:text-sm">ARD MS</span>
                </label>

                <label class="flex items-center">
                  <input type="checkbox" v-model="form.referredTo" value="RSCIG" class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields || isClosingOfficeSelected" />
                  <span class="text-xs sm:text-sm">RSCIG</span>
                </label>

                <label class="flex items-center">
                  <input type="checkbox" v-model="form.referredTo" value="MGB" class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }" :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">MGB</span>
                </label>
                <label class="flex items-center">
                  <input type="checkbox" v-model="form.referredTo" value="ARD TS" class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields || isClosingOfficeSelected" />
                  <span class="text-xs sm:text-sm">ARD TS</span>
                </label>
                <label class="flex items-center">
                  <input type="checkbox" v-model="form.referredTo" value="EMB" class="mr-2 flex-shrink-0"
                    :class="{ 'cursor-not-allowed': !canEditOredFields }" :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">EMB</span>
                </label>
              </div>
              <p v-if="validation.referredTo" class="text-red-500 text-xs mt-1">
                {{ validation.referredTo }}
              </p>
            </div>
            <div class="border border-gray-400 p-10" :class="{ 'opacity-200': !canEditOredFields }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RELEASED TO BUREAUS:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker v-model="form.dateTimeReleasedToBureaus" id="dateTimeReleasedToBureaus" class="flex-1"
                  :class="{ 'cursor-not-allowed': shouldReleaseToBureausBeDisabled }"
                  :disabled="shouldReleaseToBureausBeDisabled"
                  @click="shouldReleaseToBureausBeDisabled && $event.preventDefault()" />
                <input type="time" v-model="form.dateTimeReleasedToBureausTime"
                  class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                  :class="{ 'cursor-not-allowed': shouldReleaseToBureausBeDisabled }"
                  :disabled="shouldReleaseToBureausBeDisabled" />
              </div>
            </div>
          </div>

          <div class="order-3">
            <div class="border border-gray-400 p-3" :class="{
              'opacity-200 pointer-events-none': !canEditOredFields,
              'border-red-500': validation.redInstructions || validation.redInstructionsTimestamp,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">RED's INSTRUCTIONS:</label>
              <div class="space-y-2 mb-4">
                <label class="flex items-start">
                  <input type="checkbox" v-model="form.redInstructions" value="For Dissemination"
                    class="mr-2 mt-0.5 flex-shrink-0" :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">For Dissemination</span>
                </label>
                <label class="flex items-start">
                  <input type="checkbox" v-model="form.redInstructions" value="For Compliance"
                    class="mr-2 mt-0.5 flex-shrink-0" :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">For Compliance</span>
                </label>
                <label class="flex items-start">
                  <input type="checkbox" v-model="form.redInstructions" value="For Discussion"
                    class="mr-2 mt-0.5 flex-shrink-0" :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">For Discussion</span>
                </label>
                <label class="flex items-start">
                  <input type="checkbox" v-model="form.redInstructions" value="For Appropriate Action"
                    class="mr-2 mt-0.5 flex-shrink-0" :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">For Appropriate Action</span>
                </label>
                <label class="flex items-start">
                  <input type="checkbox" v-model="form.redInstructions" value="For Record/File/Reference"
                    class="mr-2 mt-0.5 flex-shrink-0" :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">For Record/File/Reference</span>
                </label>
                <label class="flex items-start">
                  <input type="checkbox" v-model="form.redInstructions" value="For Review/Evaluation/Recommendation"
                    class="mr-2 mt-0.5 flex-shrink-0" :class="{ 'cursor-not-allowed': !canEditOredFields }"
                    :disabled="!canEditOredFields" />
                  <span class="text-xs sm:text-sm">For Review/Evaluation/Recommendation</span>
                </label>
              </div>
              <p v-if="validation.redInstructions" class="text-red-500 text-xs mt-1">
                {{ validation.redInstructions }}
              </p>
              <textarea v-model="form.redInstructionsTimestamp" placeholder="Input box for RED's instructions"
                class="w-full border border-gray-400 p-2 text-xs sm:text-sm focus-within:ring-1 focus-within:ring-teal-500 resize-none min-h-[80px]"
                :class="{
                  'cursor-not-allowed': !canEditOredFields,
                  'border-red-500': validation.redInstructionsTimestamp,
                }" data-field="redInstructionsTimestamp" @focus="addDateTimeStamp"
                :disabled="!canEditOredFields"></textarea>
              <p v-if="validation.redInstructionsTimestamp" class="text-red-500 text-xs mt-1">
                {{ validation.redInstructionsTimestamp }}
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3 opacity-200">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY OARD
            </label>
            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
              <DatePicker v-model="form.dateTimeReceivedByOard" id="dateTimeReceivedByOard"
                class="flex-1 cursor-not-allowed" disabled />
              <input type="time" v-model="form.dateTimeReceivedByOardTime"
                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm cursor-not-allowed bg-gray-100"
                disabled />
            </div>
          </div>
          <div class="border border-gray-400 p-3 opacity-200">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY FINAL ACTION OFFICE:
            </label>

            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
              <DatePicker v-model="form.dateTimeReceivedByFinalAction" id="dateTimeReceivedByFinalAction"
                class="flex-1 cursor-not-allowed" disabled />
              <input type="time" v-model="form.dateTimeReceivedByFinalActionTime"
                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 cursor-not-allowed text-center outline-none px-3 py-1 text-xs sm:text-sm"
                disabled />
            </div>
            <input type="checkbox" v-model="form.noComplianceRequired" value="No Compliance Required"
              class="flex-shrink-0 cursor-not-allowed" disabled />
            <label class="text-xs sm:text-sm font-medium text-gray-700 ml-2 cursor-not-allowed">
              No Compliance Required:
            </label>
          </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3 opacity-200">
            <div class="p-2 sm:p-4">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-3">FINAL ACTION OFFICE:</label>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="ADMIN DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">ADMIN DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="FINANCE DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">FINANCE DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="LEGAL DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">LEGAL DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="PMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">PMD</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="RSCIG"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">RSCIG</span>
                  </label>
                </div>
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="CDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">CDD</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="ED"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">ED</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="LPDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">LPDD</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="SMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">SMD</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.finalActionOffice" value="OARDTS-Task Force"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs">OARDTS-Task Force</span>
                  </label>
                </div>
              </div>
            </div>
          </div>
          <div class="space-y-3">
            <div class="border border-gray-400 p-3 min-h-[160px] opacity-200">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                INSTRUCTIONS FOR FINAL ACTION OFFICE:
              </label>
              <textarea v-model="form.instructionsForFinalAction"
                class="w-full h-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm cursor-not-allowed" rows="5"
                data-field="instructionsForFinalAction" @focus="addDateTimeStamp" disabled></textarea>
            </div>

            <div class="border border-gray-400 p-3 opacity-200">
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2 text-xs">
                <label class="flex items-center">
                  <input type="radio" name="instructionType" value="Simple" v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed" disabled />
                  <span class="truncate">Simple</span>
                </label>
                <label class="flex items-center">
                  <input type="radio" name="instructionType" value="Complex" v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed" disabled />
                  <span class="truncate">Complex</span>
                </label>
                <label class="flex items-center">
                  <input type="radio" name="instructionType" value="Highly Technical" v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed" disabled />
                  <span class="truncate">Highly Technical</span>
                </label>
                <label class="flex items-center">
                  <input type="radio" name="instructionType" value="Hotline" v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed" disabled />
                  <span class="truncate">Hotline</span>
                </label>
                <label class="flex items-center">
                  <input type="radio" name="instructionType" value="Legal Concern" v-model="form.instructionType"
                    class="mr-1 accent-red-500 flex-shrink-0 cursor-not-allowed" disabled />
                  <span class="truncate">Legal Concern</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="space-y-4">
            <div class="border border-gray-400 p-3 min-h-[120px] opacity-200">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">ARD's INSTRUCTIONS:</label>
              <textarea v-model="form.ardInstructions"
                class="w-full h-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm cursor-not-allowed" rows="5"
                data-field="ardInstructions" disabled></textarea>
            </div>

            <div class="border border-gray-400 p-[18px] opacity-200">
              <div class="block text-xs sm:text-sm font-medium text-black-700 mb-2 ">
                ROUTE OF DOCUMENT FOR APPROVAL:
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3 ">
                <div class="col-span-4 text-sm mt-3">DATE & TIME RECEIVED BY OARD:</div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker v-model="form.routeForApproval.dateTimeReceivedByOard"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input type="time" v-model="form.routeForApproval.timeReceivedByOard"
                      class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                      disabled />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2">
                <div class="col-span-4 text-sm italic pl-4 mt-3">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8 mt-1">
                    <DatePicker v-model="form.dateReturnedToActionOfficeForRevision"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4">
                <div class="col-span-4 text-sm italic pl-4 mt-7">
                  DATE RECEIVED BY OARD AFTER REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8 mt-4">
                    <DatePicker v-model="form.dateReceivedByOardAfterRevision"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3">
                <div class="col-span-4 text-sm mt-2">DATE & TIME RECEIVED BY ORED:</div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker v-model="form.routeForApproval.dateTimeReceivedByOred"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input type="time" v-model="form.routeForApproval.timeReceivedByOred"
                      class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                      disabled />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2">
                <div class="col-span-4 text-sm italic pl-4 mt-3">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8 mt-2">
                    <DatePicker v-model="form.dateReturnedToActionOfficeForRevision2"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4">
                <div class="col-span-4 text-sm italic pl-4 mt-5">
                  DATE RECEIVED BY ORED AFTER REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8 mt-4">
                    <DatePicker v-model="form.dateReceivedByOredAfterRevision"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2">
                <div class="col-span-4 text-sm mt-3">
                  DATE & TIME RELEASED TO ACTION OFFICE (APPROVED):
                </div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker v-model="form.routeForApproval.dateTimeReleasedToActionOffice"
                      class="w-full h-full border-0 outline-none bg-transparent cursor-not-allowed" disabled />
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input type="time" v-model="form.routeForApproval.timeReleasedToActionOffice"
                      class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                      disabled />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="space-y-5">
            <div class="border border-gray-400 p-3 opacity-200">
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">DATE AND TIME DOCUMENT RE-ROUTED TO:</label>
                <div class="flex space-x-4">
                  <DatePicker v-model="form.dateTimeDocumentRerouted" id="dateTimeDocumentRerouted"
                    class="flex-1 cursor-not-allowed" disabled />
                  <input type="time" v-model="form.dateTimeDocumentReroutedTime"
                    class="flex-1 border border-gray-400 h-[41px] cursor-not-allowed rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-sm mb-4 h-9"
                    disabled />
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="ADMIN DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">ADMIN DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="FINANCE DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">FINANCE DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="LEGAL DIVISION"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">LEGAL DIVISION</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="PMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">PMD</span>
                  </label>
                </div>
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="RSCIG"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">RSCIG</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="CDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">CDD</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="ED"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">ED</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="LPDD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">LPDD</span>
                  </label>
                </div>
                <div class="space-y-2">
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="SMD"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">SMD</span>
                  </label>
                  <label class="flex items-start">
                    <input type="checkbox" v-model="form.reRoutedTo" value="OARDTS-Task Force"
                      class="mr-2 mt-0.5 flex-shrink-0 cursor-not-allowed" disabled />
                    <span class="text-xs sm:text-sm">OARDTS-Task Force</span>
                  </label>
                </div>
              </div>
            </div>

            <div class="border border-gray-400 p-3 opacity-200">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY RE-ROUTED OFFICE:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker v-model="form.dateTimeReceivedByReroutedOffice" id="dateTimeReceivedByReroutedOffice"
                  class="flex-1 cursor-not-allowed" disabled />
                <input type="time" v-model="form.dateTimeReceivedByReroutedOfficeTime"
                  class="flex-1 border border-gray-400 h-[41px] cursor-not-allowed rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-xs sm:text-sm"
                  disabled />
              </div>
            </div>

            <div class="border border-gray-400 p-3 opacity-200">
              <div class="space-y-3">
                <label class="block text-xs sm:text-sm font-medium text-gray-700">
                  UPLOADING OF FINAL ACTION:
                </label>
                <div>
                  <button type="button" @click="triggerFinalActionUpload"
                    class="bg-teal-500 text-white px-3 py-2 rounded text-xs hover:bg-teal-600 transition-colors w-full cursor-not-allowed sm:w-auto"
                    disabled>
                    Upload File
                  </button>
                  <span class="text-xs text-gray-500 truncate">
                    {{ uploadedFinalActionFileName || 'No file selected' }}
                  </span>
                  <input ref="uploadFinalActionRef" type="file" class="hidden" accept=".pdf,application/pdf"
                    @change="handleFileChange" />
                </div>

                <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2 sm:items-center">
                  <label for="dateReleased" class="text-xs sm:text-sm font-medium">DATE RELEASED:</label>
                  <DatePicker v-model="form.uploadingFinalAction.dateReleased" id="dateReleased"
                    class="flex-1 sm:w-auto cursor-not-allowed" disabled />
                </div>

                <div>
                  <label class="block text-xs mb-2">MODE:</label>
                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    <label class="flex items-center">
                      <input type="checkbox" v-model="form.uploadingFinalAction.mode" value="Email"
                        class="mr-2 flex-shrink-0 cursor-not-allowed" disabled />
                      <span class="text-xs sm:text-sm">Email</span>
                    </label>
                    <label class="flex items-center">
                      <input type="checkbox" v-model="form.uploadingFinalAction.mode" value="Hand-Carry"
                        class="mr-2 flex-shrink-0 cursor-not-allowed" disabled />
                      <span class="text-xs sm:text-sm">Hand-Carry</span>
                    </label>
                    <label class="flex items-center">
                      <input type="checkbox" v-model="form.uploadingFinalAction.mode" value="Postal Services"
                        class="mr-2 flex-shrink-0 cursor-not-allowed" disabled />
                      <span class="text-xs sm:text-sm">Postal Services</span>
                    </label>
                    <label class="flex items-center">
                      <input type="checkbox" v-model="form.uploadingFinalAction.mode" value="Courier"
                        class="mr-2 flex-shrink-0 cursor-not-allowed" disabled />
                      <span class="text-xs sm:text-sm">Courier</span>
                    </label>
                    <label class="flex items-center">
                      <input type="checkbox" v-model="form.uploadingFinalAction.mode" value="Fax"
                        class="mr-2 flex-shrink-0 cursor-not-allowed" disabled />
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

    <Dialog :is-open="showConfirmClose" type="modal" title="Confirm Close"
      description="Are you sure you want to close this form? Any unsaved changes will be lost." @close="cancelClose"
      z-index="z-[10001]">
      <div class="mt-4 flex justify-end space-x-2">
        <Button @click="cancelClose" variant="danger">Cancel</Button>
        <Button @click="confirmClose" variant="success">Close</Button>
      </div>
    </Dialog>
  </Dialog>
</template>

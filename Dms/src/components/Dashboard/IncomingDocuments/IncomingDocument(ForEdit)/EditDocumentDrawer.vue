<script setup lang="ts">
import { ref, reactive, watch, computed, onUnmounted, onMounted } from 'vue'
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import Button from '@/components/ui/button/Button.vue'
import DatePicker from '@/components/ui/datepicker/Datepicker.vue'
import apiClient from '@/services/api'
import { PrinterIcon } from '@heroicons/vue/24/outline'
import toast from '@/components/ui/message/toast'
import type { ValidationState } from '@/components/Dashboard/IncomingDocuments/Incomingdocument(foradding)/index'

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true,
  },
  document: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['close', 'documentUpdated'])

// --- RBAC State ---
const userDepartment = ref('')
const isUserOred = computed(() => userDepartment.value.toUpperCase() === 'ORED')
const isActionOfficeUser = computed(() =>
  ['ARD MS', 'ARD TS'].includes(userDepartment.value.toUpperCase()),
)

const fetchUserDepartment = async () => {
  try {
    const response = await apiClient.get('/dms/user-department')
    userDepartment.value = response.data.user_dept || ''
  } catch (error) {
    console.error('Failed to fetch user department:', error)
  }
}

onMounted(() => {
  fetchUserDepartment()
})
// -----------------------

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
  uploadFinalActionDocument: '',
  uploadDateReleased: '',
  uploadModeOfRelease: '',
})

const form = reactive({
  receivingOffice: '',
  documentNo: '',
  dateReceived: null,
  timeReceived: '',
  documentDeadline: null,
  artaDeadline: '',
  documentClassification: '',
  subject: '',
  senderName: '',
  originalDocumentPath: '',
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
  dateTimeReceivedByFinalActionTime: null, // Changed from '' to null for easier check
  noComplianceRequired: false,
  finalActionOffice: [],
  instructionsForFinalAction: '',
  instructionType: '',
  ardInstructions: '', // ✅ Approval (flat fields, matches payload)

  dateTimeReceivedByOardApproval: null,
  timeReceivedByOardApproval: '',
  oardDateReturnedForRevision: null,
  dateReceivedByOardAfterRevision: null,

  dateTimeReceivedByOred: null,
  timeReceivedByOred: '',
  oredDateReturnedForRevision: null,
  dateReceivedByOredAfterRevision: null,

  dateTimeReleasedToActionOffice: null,
  timeReleasedToActionOffice: '', // ✅ Rerouted

  dateTimeDocumentRerouted: null,
  dateTimeDocumentReroutedTime: '',
  dateTimeReceivedByReroutedOffice: null,
  dateTimeReceivedByReroutedOfficeTime: '',
  reRoutedTo: [], // ✅ Uploading final action

  uploadingFinalAction: {
    dateReleased: null,
    mode: [],
    finalActionDocument: null, // File object
    finalActionDocumentName: '', // File name
  },
})

const isLoadingSuggestions = ref(false)
const showSuggestions = ref(false)
const subjectSuggestions = ref([])
const debounceTimeout = ref(null)

// --- EAGER VALIDATION STATE ---
const isFormDirtyWithErrors = ref(false)
// -----------------------------

const validateReleaseDateRequired = computed(() => {
  if (!isUserOred.value) return false

  const referredOffices = form.referredTo.map((office) => office.toUpperCase())
  const hasMgbOrEmb = referredOffices.includes('MGB') || referredOffices.includes('EMB')
  const hasReleaseDate = form.dateTimeReleasedToBureaus && form.dateTimeReleasedToBureausTime

  return hasMgbOrEmb && !hasReleaseDate
})

const checkValidation = () => {
  let isValid = true
  const currentUserDept = userDepartment.value.toUpperCase().trim()
  const isOardUser = ['ARD MS', 'ARD TS'].includes(currentUserDept)
  const isArdOffice = ['ARD MS', 'ARD TS'].includes(currentUserDept)
  const isReferredToAnyArdOffice = form.referredTo.some((office) =>
    ['ARD MS', 'ARD TS'].includes(office),
  )

  const isRscigBypassActive = isUserRscig.value && isRscigBypass.value
  const isGeneralFinalActionDesk = isUserFinalActionDesk.value && !isRscigBypassActive
  const isReroutedRecipient = isCurrentUserAReroutedRecipient.value

  // 1. Clear previous validation messages
  Object.keys(validation).forEach((key) => {
    validation[key as keyof ValidationState] = ''
  })

  // --- 1. Common Fields Validation (If user is the original receiver) ---
  if (isUserOriginalReceiver.value) {
    const commonRequiredFields: (keyof typeof form)[] = [
      'dateReceived',
      'timeReceived',
      'documentClassification',
      'subject',
      'senderName',
    ]

    commonRequiredFields.forEach((field) => {
      const value = form[field]
      if (!value || (Array.isArray(value) && value.length === 0)) {
        const formattedFieldName = field.replace(/([A-Z])/g, ' $1').toLowerCase()
        validation[field as keyof ValidationState] = `${formattedFieldName} is required`
        isValid = false
      }
    })
  }

  // --- 2. ORED/HEA Fields Validation ---
  if (isUserOred.value) {
    const oredRequiredFields: { field: keyof typeof form; validationKey: keyof ValidationState }[] =
      [
        { field: 'dateTimeReceivedByOredOrHea', validationKey: 'dateTimeReceivedByOredOrHea' },
        { field: 'timeReceivedByOredOrHea', validationKey: 'timeReceivedByOredOrHea' },
        { field: 'remarksFromOredOrHea', validationKey: 'remarksFromOredOrHea' },
        { field: 'referredTo', validationKey: 'referredTo' },
        { field: 'redInstructions', validationKey: 'redInstructions' },
      ]

    oredRequiredFields.forEach(({ field, validationKey }) => {
      const value = form[field]
      if (!value || (Array.isArray(value) && value.length === 0)) {
        const formattedFieldName = field.replace(/([A-Z])/g, ' $1').toLowerCase()
        validation[validationKey] = `${formattedFieldName} is required`
        isValid = false
      }
    })

    if (form.redInstructions.length > 0 && !form.redInstructionsTimestamp) {
      validation.redInstructionsTimestamp = `This field is required.`
      isValid = false
    }

    // Conditional Requirement: MGB/EMB Release Date/Time
    const referredOffices = form.referredTo.map((office) => office.toUpperCase())
    const hasMgbOrEmb = referredOffices.includes('MGB') || referredOffices.includes('EMB')

    if (hasMgbOrEmb) {
      if (!form.dateTimeReleasedToBureaus) {
        validation.dateTimeReleasedToBureaus = 'This field is required.'
        isValid = false
      }
      if (!form.dateTimeReleasedToBureausTime) {
        validation.dateTimeReleasedToBureausTime = 'This field is required.'
        isValid = false
      }
    }
  }

  // --- 3. Final Action Office Assignment Validation ---
  const isFinalActionOfficeBeingModified =
    !areOardRoutingFieldsDisabled.value &&
    isArdOffice &&
    isReferredToAnyArdOffice &&
    !isRscigBypass.value

  if (isFinalActionOfficeBeingModified) {
    const isMsUser = currentUserDept === 'ARD MS'
    const allowedGroup = isMsUser ? ARD_MS_FINAL_ACTION_GROUP : ARD_TS_FINAL_ACTION_GROUP
    const allowedOfficesUpper = allowedGroup.map((office) => office.toUpperCase().trim())

    const selectedOffices = form.finalActionOffice.map((office) => office.toUpperCase().trim())

    const userHasSelectedFromTheirGroup = selectedOffices.some((office) =>
      allowedOfficesUpper.includes(office),
    )

    if (!userHasSelectedFromTheirGroup) {
      validation.finalActionOffice =
        'Please select at least one Final Action Office from your group.'
      isValid = false
    } else {
      const previousFinalActionOffices = props.document.oard?.final_action_office
        ? toArray(props.document.oard.final_action_office).map((office) =>
          office.toUpperCase().trim(),
        )
        : []
      const newOfficesBeingAdded = selectedOffices.filter(
        (office) => !previousFinalActionOffices.includes(office),
      )
      const hasInvalidNewSelection = newOfficesBeingAdded.some(
        (selected) => !allowedOfficesUpper.includes(selected),
      )
      if (hasInvalidNewSelection) {
        validation.finalActionOffice = `Invalid selection. Only offices within ${currentUserDept}'s group are allowed.`
        isValid = false
      }

      const officesBeingRemoved = previousFinalActionOffices.filter(
        (office) => !selectedOffices.includes(office),
      )
      const otherArdGroup = isMsUser ? ARD_TS_FINAL_ACTION_GROUP : ARD_MS_FINAL_ACTION_GROUP
      const otherArdGroupUpper = otherArdGroup.map((office) => office.toUpperCase().trim())
      const isRemovingOtherGroupOffices = officesBeingRemoved.some((office) =>
        otherArdGroupUpper.includes(office),
      )
      if (isRemovingOtherGroupOffices) {
        validation.finalActionOffice = `You cannot remove offices from ${isMsUser ? 'ARD TS' : 'ARD MS'}'s group. You can only add or keep offices from your own group.`
        isValid = false
      }
    }

    // OARD Receipt and Instructions validation when routing
    if (isArdOffice && isReferredToAnyArdOffice && !areOardRoutingFieldsDisabled.value) {
      if (!form.dateTimeReceivedByOard) {
        validation.dateTimeReceivedByOard = 'This field is required.'
        isValid = false
      }
      if (!form.dateTimeReceivedByOardTime) {
        validation.timeReceivedByOard = 'This field is required.'
        isValid = false
      }
      if (!form.ardInstructions || form.ardInstructions.trim() === '') {
        validation.ardInstructions = 'This field is required.'
        isValid = false
      }
    }
  }

  // --- 4. Final Action Completion Validation ---
  const isFinalActionMandatory =
    (isRscigBypassActive && isUserRscig.value && !isMyOfficeComplianceFinished.value) ||
    (isGeneralFinalActionDesk && !isMyOfficeComplianceFinished.value)

  if (isFinalActionMandatory) {
    // 4a. Mandatory Fields Check
    if (!form.instructionsForFinalAction || form.instructionsForFinalAction.trim() === '') {
      validation.instructionsForFinalAction = 'This field is required.'
      isValid = false
    }
    if (!form.dateTimeReceivedByFinalAction) {
      validation.dateTimeReceivedByFinalAction = 'This field is required.'
      isValid = false
    }
    if (!form.dateTimeReceivedByFinalActionTime) {
      validation.timeReceivedByFinalAction = 'This field is required.'
      isValid = false
    }

    // 4b. EITHER Instruction Type OR No Compliance (Mutual Exclusion)
    const isInstructionTypeSelected = !!form.instructionType
    const isNoComplianceChecked = form.noComplianceRequired

    const customMessage =
      isRscigBypassActive && isUserRscig.value
        ? 'RSCIG must select an Instruction Type or check "No Compliance Required" to finalize the action.'
        : 'You must select an Instruction Type or check "No Compliance Required" to finalize the action.'

    if (!isInstructionTypeSelected && !isNoComplianceChecked) {
      validation.instructionType = customMessage
      isValid = false
    }
  }

  // --- 5. Reroute Validation ---
  const isRerouteInitiated = form.reRoutedTo && form.reRoutedTo.length > 0
  const canInitiateReroute = isUserFinalActionDesk.value || isRscigBypassActive

  if (canInitiateReroute && isRerouteInitiated) {
    if (!form.dateTimeDocumentRerouted) {
      validation.dateTimeDocumentRerouted = 'This field is required.'
      isValid = false
    }
    if (!form.dateTimeDocumentReroutedTime) {
      validation.dateTimeDocumentReroutedTime = 'This field is required.'
      isValid = false
    }
  }

  // --- 6. Reroute Receipt Validation ---
  const isRerouteReceiptMandatory =
    isReroutedRecipient &&
    isMyRerouteReceiptPending.value &&
    (isFinalActionMandatory || !!form.dateTimeDocumentRerouted)

  if (isRerouteReceiptMandatory) {
    if (!form.dateTimeReceivedByReroutedOffice) {
      validation.dateTimeReceivedByReroutedOffice = 'This field is required.'
      isValid = false
    }
    if (!form.dateTimeReceivedByReroutedOfficeTime) {
      validation.dateTimeReceivedByReroutedOfficeTime = 'This field is required.'
      isValid = false
    }
  }

  // --- 7. OARD APPROVAL FLOW VALIDATION ---
  const hasOardRoutingCompleted = !!form.finalActionOffice && form.finalActionOffice.length > 0
  const finalActionOfficesUpper = form.finalActionOffice.map(office => office.toUpperCase().trim())

  const isMsUser = currentUserDept === 'ARD MS'
  const myOfficeGroup = isMsUser ? ARD_MS_FINAL_ACTION_GROUP : ARD_TS_FINAL_ACTION_GROUP
  const myOfficeGroupUpper = myOfficeGroup.map(office => office.toUpperCase().trim())

  const isMyOfficeGroupAssigned = finalActionOfficesUpper.some(office =>
    myOfficeGroupUpper.includes(office)
  )

  if (isOardUser && isMyOfficeGroupAssigned && isFinalActionCompletedForApprovalFlow.value && hasOardRoutingCompleted) {
    // A. Initial OARD Receipt Validation - MANDATORY (both date and time)
    const hasOardDate = !!form.dateTimeReceivedByOardApproval
    const hasOardTime = !!form.timeReceivedByOardApproval

    if (!hasOardDate || !hasOardTime) {
      if (!hasOardDate) {
        validation.dateTimeReceivedByOardApproval = 'Initial OARD receipt date is required.'
        isValid = false
      }
      if (!hasOardTime) {
        validation.timeReceivedByOardApproval = 'Initial OARD receipt time is required.'
        isValid = false
      }
    }

    // B. OARD Revision Fields - Paired Validation (both or neither)
    const hasReturnDate = !!form.oardDateReturnedForRevision
    const hasReceiptAfterRevision = !!form.dateReceivedByOardAfterRevision

    if (hasReturnDate !== hasReceiptAfterRevision) {
      if (hasReturnDate && !hasReceiptAfterRevision) {
        validation.dateReceivedByOardAfterRevision =
          'Receipt date after revision is required when return date is provided.'
        isValid = false
      }
      if (!hasReturnDate && hasReceiptAfterRevision) {
        validation.oardDateReturnedForRevision =
          'Return date is required when receipt after revision is provided.'
        isValid = false
      }
    }

    // C. OARD Date Order Validation (only if ALL required dates exist)
    if (hasOardDate && hasReturnDate && hasReceiptAfterRevision) {
      try {
        const initialReceipt = new Date(form.dateTimeReceivedByOardApproval)
        const returnDate = new Date(form.oardDateReturnedForRevision)
        const receiptAfterRevision = new Date(form.dateReceivedByOardAfterRevision)

        if (returnDate <= initialReceipt) {
          validation.oardDateReturnedForRevision =
            'Return date must be after the initial OARD receipt date.'
          isValid = false
        }

        if (receiptAfterRevision <= returnDate) {
          validation.dateReceivedByOardAfterRevision =
            'Receipt after revision must be after the return date.'
          isValid = false
        }

        if (receiptAfterRevision <= initialReceipt) {
          validation.dateReceivedByOardAfterRevision =
            'Receipt after revision must be after the initial receipt date.'
          isValid = false
        }
      } catch (error) {
        console.error('OARD date parsing error:', error)
        validation.dateTimeReceivedByOardApproval = 'Invalid date format detected.'
        isValid = false
      }
    }
  }

  // --- 7B. ORED APPROVAL FLOW VALIDATION ---
  if (isUserOred.value) {
    const isOardInitialReceiptComplete =
      !!form.dateTimeReceivedByOardApproval && !!form.timeReceivedByOardApproval

    if (isOardInitialReceiptComplete) {
      // A. Initial ORED Receipt - MANDATORY (both date and time)
      const hasOredDate = !!form.dateTimeReceivedByOred
      const hasOredTime = !!form.timeReceivedByOred

      if (!hasOredDate || !hasOredTime) {
        if (!hasOredDate) {
          validation.dateTimeReceivedByOred = 'ORED receipt date is required.'
          isValid = false
        }
        if (!hasOredTime) {
          validation.timeReceivedByOred = 'ORED receipt time is required.'
          isValid = false
        }
      }

      // B. ORED Revision Fields - Paired Validation (both or neither)
      const hasOredReturnDate = !!form.oredDateReturnedForRevision
      const hasOredReceiptAfterRevision = !!form.dateReceivedByOredAfterRevision

      if (hasOredReturnDate !== hasOredReceiptAfterRevision) {
        if (hasOredReturnDate && !hasOredReceiptAfterRevision) {
          validation.dateReceivedByOredAfterRevision =
            'Receipt after revision is required when return date is provided.'
          isValid = false
        }
        if (!hasOredReturnDate && hasOredReceiptAfterRevision) {
          validation.oredDateReturnedForRevision =
            'Return date is required when receipt after revision is provided.'
          isValid = false
        }
      }

      // C. ORED Date Order Validation (only if required dates exist)
      if (hasOredDate && hasOredReturnDate && hasOredReceiptAfterRevision) {
        try {
          const oredInitialReceipt = new Date(form.dateTimeReceivedByOred)
          const oredReturnDate = new Date(form.oredDateReturnedForRevision)
          const oredReceiptAfterRevision = new Date(form.dateReceivedByOredAfterRevision)

          if (oredReturnDate <= oredInitialReceipt) {
            validation.oredDateReturnedForRevision =
              'Return date must be after the initial ORED receipt date.'
            isValid = false
          }

          if (oredReceiptAfterRevision <= oredReturnDate) {
            validation.dateReceivedByOredAfterRevision =
              'Receipt after revision must be after the return date.'
            isValid = false
          }

          if (oredReceiptAfterRevision <= oredInitialReceipt) {
            validation.dateReceivedByOredAfterRevision =
              'Receipt after revision must be after the initial ORED receipt date.'
            isValid = false
          }
        } catch (error) {
          console.error('ORED date parsing error:', error)
          validation.dateTimeReceivedByOred = 'Invalid date format detected.'
          isValid = false
        }
      }

      // D. Cross-Validation: ORED must come after OARD chronologically
      if (hasOredDate && hasOredTime) {
        try {
          const oardReceiptDateTime = new Date(
            `${form.dateTimeReceivedByOardApproval} ${form.timeReceivedByOardApproval}`,
          )
          const oredReceiptDateTime = new Date(
            `${form.dateTimeReceivedByOred} ${form.timeReceivedByOred}`,
          )

          if (oredReceiptDateTime < oardReceiptDateTime) {
            validation.dateTimeReceivedByOred = 'ORED receipt cannot be before OARD receipt.'
            isValid = false
          }
        } catch (error) {
          console.error('Cross-validation date parsing error:', error)
        }
      }

      // E. Final Release Validation - MANDATORY when ORED flow is complete
      const isOredFlowComplete =
        hasOredDate &&
        hasOredTime &&
        (!hasOredReturnDate || (hasOredReturnDate && hasOredReceiptAfterRevision))

      if (isOredFlowComplete) {
        const hasReleaseDate = !!form.dateTimeReleasedToActionOffice
        const hasReleaseTime = !!form.timeReleasedToActionOffice

        if (!hasReleaseDate || !hasReleaseTime) {
          if (!hasReleaseDate) {
            validation.dateTimeReleasedToActionOffice =
              'Final release date is required to complete ORED approval.'
            isValid = false
          }
          if (!hasReleaseTime) {
            validation.timeReleasedToActionOffice =
              'Final release time is required to complete ORED approval.'
            isValid = false
          }
        }

        if (hasReleaseDate && hasReleaseTime) {
          try {
            const lastOredDate = hasOredReceiptAfterRevision
              ? new Date(form.dateReceivedByOredAfterRevision!)
              : new Date(form.dateTimeReceivedByOred!)
            const releaseDate = new Date(form.dateTimeReleasedToActionOffice!)

            if (releaseDate <= lastOredDate) {
              validation.dateTimeReleasedToActionOffice =
                'Release date must be after the last ORED receipt date.'
              isValid = false
            }
          } catch (error) {
            console.error('Final release date parsing error:', error)
            validation.dateTimeReleasedToActionOffice = 'Invalid date format detected.'
            isValid = false
          }
        }
      }
    }
  }

  // --- 8. UPLOADING OF FINAL ACTION VALIDATION ---
  const isUploadSectionAccessible = canAccessUploadSection.value
  const isUploadAllowed = canUploadFinalAction.value

  // Check if user is attempting to upload (any field is filled)
  const isAttemptingUpload =
    form.uploadingFinalAction.finalActionDocument ||
    form.uploadingFinalAction.finalActionDocumentName ||
    form.uploadingFinalAction.dateReleased ||
    (form.uploadingFinalAction.mode && form.uploadingFinalAction.mode.length > 0)

  if (isUploadSectionAccessible && isUploadAllowed && isAttemptingUpload) {
    // A. File Upload Validation
    if (!form.uploadingFinalAction.finalActionDocument &&
      !form.uploadingFinalAction.finalActionDocumentName) {
      validation.uploadFinalActionDocument = 'Final action document is required.'
      isValid = false
    }

    // B. Date Released Validation
    if (!form.uploadingFinalAction.dateReleased) {
      validation.uploadDateReleased = 'Date released is required.'
      isValid = false
    }

    // C. Mode of Release Validation
    if (!form.uploadingFinalAction.mode || form.uploadingFinalAction.mode.length === 0) {
      validation.uploadModeOfRelease = 'At least one mode of release must be selected.'
      isValid = false
    }

    // D. Date Order Validation
    if (form.uploadingFinalAction.dateReleased) {
      try {
        const releaseDate = new Date(form.uploadingFinalAction.dateReleased)

        // Check against ORED release date if approval flow exists
        if (form.dateTimeReleasedToActionOffice) {
          const oredReleaseDate = new Date(form.dateTimeReleasedToActionOffice)

          if (releaseDate < oredReleaseDate) {
            validation.uploadDateReleased =
              'Upload release date cannot be before ORED approval release date.'
            isValid = false
          }
        }

        // Check against final action receipt date
        if (form.dateTimeReceivedByFinalAction) {
          const finalActionDate = new Date(form.dateTimeReceivedByFinalAction)

          if (releaseDate < finalActionDate) {
            validation.uploadDateReleased =
              'Upload release date cannot be before the date you received the document.'
            isValid = false
          }
        }

      } catch (error) {
        console.error('Upload date validation error:', error)
        validation.uploadDateReleased = 'Invalid date format.'
        isValid = false
      }
    }
  }

  return isValid
}

const validateForm = () => {
  const isValid = checkValidation()

  if (!isValid) {
    isFormDirtyWithErrors.value = true
  }

  return isValid
}

// Add these methods
const handleSubjectInput = (event) => {
  const query = event.target.value.toLowerCase() // Convert input to lowercase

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
  // Delay hiding suggestions to allow for click handling
  setTimeout(() => {
    showSuggestions.value = false
  }, 200)
}

const selectSuggestion = (suggestion) => {
  form.subject = suggestion
  showSuggestions.value = false
  subjectSuggestions.value = []
}

// Clean up on component unmount
onUnmounted(() => {
  if (debounceTimeout.value) {
    clearTimeout(debounceTimeout.value)
  }
})

const isLoading = ref(false)
const formSubmitted = ref(false)
const createdDocumentId = computed(() => props.document.incoming_initial_id)
const isInstructionTypeDisabled = computed(() => form.noComplianceRequired)
const isNoComplianceDisabled = computed(() => form.instructionType !== '')

const artaDeadline = computed(() => {
  if (form.documentDeadline) {
    return 'Not Applicable'
  }

  // If artaDeadline exists in the database
  if (form.artaDeadline) {
    // Try to parse it and format it for display
    try {
      // Handle both formats: "October 24, 2025" or "2025-10-24"
      const artaDate = new Date(form.artaDeadline)

      if (isNaN(artaDate.getTime())) {
        // Fallback: If parsing fails (e.g., already formatted), return original
        return form.artaDeadline
      }

      // Format for display (human-readable)
      const options: Intl.DateTimeFormatOptions = {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
      }
      return artaDate.toLocaleDateString('en-US', options)
    } catch (error) {
      console.error('Error parsing ARTA deadline:', error)
    }
  }

  return form.artaDeadline || ''
})

// 2. Add a new method to handle the file upload
const handleFinalActionFileUpload = (event) => {
  const file = event.target.files[0]

  if (file) {
    // File size validation (10MB max)
    const maxSize = 10 * 1024 * 1024 // 10MB in bytes
    if (file.size > maxSize) {
      validation.uploadFinalActionDocument = 'File size must not exceed 10MB.'
      form.uploadingFinalAction.finalActionDocument = null
      form.uploadingFinalAction.finalActionDocumentName = ''
      return
    }

    // File type validation
    const allowedTypes = [
      'application/pdf',
      'application/msword',
      'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ]

    if (!allowedTypes.includes(file.type)) {
      validation.uploadFinalActionDocument =
        'Only PDF, DOC, and DOCX files are allowed.'
      form.uploadingFinalAction.finalActionDocument = null
      form.uploadingFinalAction.finalActionDocumentName = ''
      return
    }

    // Clear validation if file is valid
    validation.uploadFinalActionDocument = ''
    form.uploadingFinalAction.finalActionDocument = file
    form.uploadingFinalAction.finalActionDocumentName = file.name
  } else {
    form.uploadingFinalAction.finalActionDocument = null
    form.uploadingFinalAction.finalActionDocumentName = ''
  }
}

const toArray = (value) => {
  console.log('toArray input:', value, 'type:', typeof value)

  if (Array.isArray(value)) {
    return value
  }

  if (typeof value === 'string' && value.length > 0) {
    // Handle JSON string arrays like ["item1","item2"]
    try {
      const parsed = JSON.parse(value)
      if (Array.isArray(parsed)) {
        return parsed
      }
    } catch (e) {
      // If JSON parsing fails, try comma-separated values
      return value
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item.length > 0)
    }
  }

  return []
}

watch(
  form,
  () => {
    if (!isFormDirtyWithErrors.value) {
      return
    }
    checkValidation()
  },
  { deep: true },
)
// ---------------------------------

watch(
  () => form.noComplianceRequired,
  (newValue) => {
    if (newValue) {
      // If "No Compliance Required" is checked, clear the instruction type
      form.instructionType = ''
    }
  },
)

watch(
  () => form.instructionType,
  (newValue) => {
    if (newValue) {
      // If an instruction type is selected, uncheck "No Compliance Required"
      form.noComplianceRequired = false
    }
  },
)

watch(
  () => props.isOpen,
  (open) => {
    if (!open) {
      formSubmitted.value = false // reset whenever the drawer closes
      isFormDirtyWithErrors.value = false // RESET EAGER VALIDATION STATE
    }
  },
)

// editdocumentdrawer.vue (~ line 347)
watch(
  () => props.document,
  (newDoc) => {
    if (!newDoc) return

    formSubmitted.value = false // reset on new document
    isFormDirtyWithErrors.value = false // RESET EAGER VALIDATION STATE

    Object.keys(validation).forEach((key) => {
      validation[key as keyof ValidationState] = ''
    })
  },
  { immediate: true, deep: true },
)
const shouldEnableReleaseDateTime = computed(() => {
  // Only enable for ORED users
  if (!isUserOred.value) return false

  // Check if MGB or EMB is selected
  const selectedOffices = form.referredTo.map((office) => office.toUpperCase())
  const hasClosingOffice = selectedOffices.includes('MGB') || selectedOffices.includes('EMB')

  return hasClosingOffice
})

watch(
  () => form.referredTo,
  (newReferredTo) => {
    const referredOffices = newReferredTo.map((office) => office.toUpperCase())
    const hasMgbOrEmb = referredOffices.includes('MGB') || referredOffices.includes('EMB')

    // Clear validation messages if no MGB/EMB
    if (!hasMgbOrEmb) {
      validation.dateTimeReleasedToBureaus = ''
      validation.dateTimeReleasedToBureausTime = ''
      return
    }

    // Validate if MGB/EMB is selected
    if (hasMgbOrEmb && isUserOred.value && isFormDirtyWithErrors.value) {
      // Only validate eagerly if dirty
      if (!form.dateTimeReleasedToBureaus) {
        validation.dateTimeReleasedToBureaus = 'Release date is required when referring to MGB/EMB'
      }
      if (!form.dateTimeReleasedToBureausTime) {
        validation.dateTimeReleasedToBureausTime =
          'Release time is required when referring to MGB/EMB'
      }
    }
  },
  { immediate: true },
)

watch(
  () => form.referredTo,
  (newReferredTo) => {
    // FIX: Removed 'RSCIG' so it doesn't get automatically filtered out
    // when ARD MS/TS performs its routing/selection action.
    const internalOffices = ['ARD MS', 'ARD TS']
    const isReferredToMGBOrEMB = newReferredTo.includes('MGB') || newReferredTo.includes('EMB')

    // 1. ENFORCEMENT OF MUTUAL EXCLUSION
    if (isReferredToMGBOrEMB) {
      const filteredOffices = newReferredTo.filter(
        (office: string) => !internalOffices.includes(office),
      )

      if (filteredOffices.length !== newReferredTo.length) {
        form.referredTo = filteredOffices
      }
    } else {
      const hasInternalOffice = newReferredTo.some((office: string) =>
        internalOffices.includes(office),
      )

      if (hasInternalOffice) {
        const filteredOffices = newReferredTo.filter(
          (office: string) => office !== 'MGB' && office !== 'EMB',
        )

        if (filteredOffices.length !== newReferredTo.length) {
          form.referredTo = filteredOffices
        }
      }
    }

    // 2. ORED LOGIC FOR CLOSURE DATE/TIME (Your original code remains correct)
    if (isUserOred.value) {
      if (isReferredToMGBOrEMB) {
        // Automatically set release date/time if not already set (required for closure)
        if (!form.dateTimeReleasedToBureaus || !form.dateTimeReleasedToBureausTime) {
          const now = new Date()
          form.dateTimeReleasedToBureaus = now
          const hours = String(now.getHours()).padStart(2, '0')
          const minutes = String(now.getMinutes()).padStart(2, '0')
          form.dateTimeReleasedToBureausTime = `${hours}:${minutes}`
        }
      } else if (!isReferredToMGBOrEMB) {
        // Clear fields if MGB/EMB is unchecked and ORED is the user
        form.dateTimeReleasedToBureaus = null
        form.dateTimeReleasedToBureausTime = ''
      }
    }
  },
  { deep: true },
)
const handleClose = () => {
  formSubmitted.value = false // ✅ reset state
  emit('close')
}

const getSortableTime = (history) => {
  // Uses updated_at or created_at timestamps for reliable sorting
  const dateString = history.updated_at || history.created_at
  return dateString ? new Date(dateString).getTime() : 0
}

watch(
  [() => props.document, userDepartment],
  ([newDoc, userDeptValue]) => {
    // If the document is gone or we are waiting for user data, stop the logic.
    if (!newDoc || !userDeptValue) {
      if (!newDoc) return // Reset rerouted fields immediately if userDept is not ready

      form.dateTimeDocumentRerouted = null
      form.dateTimeDocumentReroutedTime = ''
      form.reRoutedTo = []
      form.dateTimeReceivedByReroutedOffice = null
      form.dateTimeReceivedByReroutedOfficeTime = ''
      return
    } // --- CRITICAL: Define the cleaned user department here ---

    const currentUserDept = userDeptValue.toUpperCase().trim() // --------------------------------------------------------
    formSubmitted.value = false // reset on new document
    isFormDirtyWithErrors.value = false // RESET EAGER VALIDATION STATE

    Object.keys(validation).forEach((key) => {
      validation[key as keyof ValidationState] = ''
    }) // --- START CORE DOCUMENT FIELD LOADING ---

    form.receivingOffice = newDoc.receiving_office || ''
    form.documentNo = newDoc.document_no || ''
    form.dateReceived = newDoc.date_received ? new Date(newDoc.date_received) : null
    form.timeReceived = newDoc.time_received || ''
    form.documentDeadline = newDoc.document_deadline ? new Date(newDoc.document_deadline) : null
    form.artaDeadline = newDoc.arta_deadline || ''
    form.documentClassification = newDoc.document_classification || ''
    form.subject = newDoc.subject || ''
    form.senderName = newDoc.name_of_sender_and_address_or_office || ''
    form.referredTo = toArray(newDoc.referred_office)
    form.originalDocumentPath = newDoc.original_document || ''
    form.remarksFromOredOrHea = newDoc.remarks_from_ored_or_hea || ''
    form.redInstructions = toArray(newDoc.red_instructions_type)
    form.redInstructionsTimestamp = newDoc.red_instructions_remarks || '' // --- ORED/HEA ---

    form.dateTimeReceivedByOredOrHea = newDoc.date_received_by_ored_or_hea
      ? new Date(newDoc.date_received_by_ored_or_hea)
      : null
    form.timeReceivedByOredOrHea = newDoc.time_received_by_ored_or_hea || '' // --- RELEASED TO BUREAUS ---

    form.dateTimeReleasedToBureaus = newDoc.date_released_to_bureaus
      ? new Date(newDoc.date_released_to_bureaus)
      : null
    form.dateTimeReleasedToBureausTime = newDoc.time_released_to_bureaus || '' // --- OARD DATA ---

    if (newDoc.oard) {
      // Determine if the current user is an ARD office authorized to submit a receipt
      const isAuthorizedOardOffice = ['ARD MS', 'ARD TS'].includes(currentUserDept)
      const isReferredToCurrentUser = toArray(newDoc.referred_office)
        .map((office) => office.toUpperCase())
        .includes(currentUserDept)

      // Check if the user is currently allowed to record their receipt
      const canRecordMyReceipt = isAuthorizedOardOffice && isReferredToCurrentUser

      // Load OARD receipt data (decentralized by office)
      if (newDoc.oard_receipts && Array.isArray(newDoc.oard_receipts)) {
        const myOardReceipt = newDoc.oard_receipts.find(
          (receipt) => receipt.office_name?.toUpperCase().trim() === currentUserDept,
        )

        if (myOardReceipt) {
          // 1. User has submitted their receipt - show their specific data
          form.dateTimeReceivedByOard = myOardReceipt.date_received_by_oard
            ? new Date(myOardReceipt.date_received_by_oard)
            : null
          form.dateTimeReceivedByOardTime = myOardReceipt.time_received_by_oard || ''
        } else if (canRecordMyReceipt) {
          // 2. User is authorized but hasn't submitted yet - CLEAR FIELDS for new input
          form.dateTimeReceivedByOard = null
          form.dateTimeReceivedByOardTime = ''
        } else {
          // 3. User is NOT authorized to submit their own receipt (read-only view for history)
          const latestOardReceipt = [...newDoc.oard_receipts].sort((a, b) => {
            const dateA = new Date(a.updated_at || a.created_at).getTime()
            const dateB = new Date(b.updated_at || b.created_at).getTime()
            return dateB - dateA
          })[0]

          if (latestOardReceipt) {
            form.dateTimeReceivedByOard = latestOardReceipt.date_received_by_oard
              ? new Date(latestOardReceipt.date_received_by_oard)
              : null
            form.dateTimeReceivedByOardTime = latestOardReceipt.time_received_by_oard || ''
          } else {
            form.dateTimeReceivedByOard = null
            form.dateTimeReceivedByOardTime = ''
          }
        }
      } else {
        form.dateTimeReceivedByOard = null
        form.dateTimeReceivedByOardTime = ''
      }

      // --- FINAL ACTION OFFICE AND ARD INSTRUCTIONS LOADING (MUST BE HERE) ---
      // Load Final Action Office - ALWAYS load from database to display
      form.finalActionOffice = newDoc.oard.final_action_office
        ? toArray(newDoc.oard.final_action_office)
        : []
      // Load ARD Instructions
      form.ardInstructions = newDoc.oard.ard_instructions || ''

      // --- END OF newDoc.oard BLOCK ---
    } else {
      form.dateTimeReceivedByOard = null
      form.dateTimeReceivedByOardTime = ''
      form.finalActionOffice = []
      form.ardInstructions = ''
    } // === REROUTED DATA (Main Rerouting Information) ===
    // === REROUTED DATA (Main Rerouting Information) ===

    if (newDoc.rerouted) {
      form.dateTimeDocumentRerouted = newDoc.rerouted.date_rerouted
        ? new Date(newDoc.rerouted.date_rerouted)
        : null
      form.dateTimeDocumentReroutedTime = newDoc.rerouted.time_rerouted || ''
      form.reRoutedTo = toArray(newDoc.rerouted.office_rerouted)
    } else {
      form.dateTimeDocumentRerouted = null
      form.dateTimeDocumentReroutedTime = ''
      form.reRoutedTo = []
    }
    if (newDoc.rerouted_receipts && Array.isArray(newDoc.rerouted_receipts)) {
      // Check if current user is in the rerouted list
      const reroutedOffices = toArray(newDoc.rerouted?.office_rerouted).map((office) =>
        office.toUpperCase(),
      )
      const isCurrentlyRerouted = reroutedOffices.includes(currentUserDept)

      if (isCurrentlyRerouted) {
        // Find the receipt record for the current user's office
        const myReceipt = newDoc.rerouted_receipts.find(
          (receipt) => receipt.office_name?.toUpperCase().trim() === currentUserDept,
        )

        if (myReceipt) {
          // User has already submitted their receipt - show their data
          form.dateTimeReceivedByReroutedOffice = myReceipt.date_received
            ? new Date(myReceipt.date_received)
            : null
          form.dateTimeReceivedByReroutedOfficeTime = myReceipt.time_received || ''
        } else {
          // User is newly rerouted but hasn't submitted receipt yet - clear fields
          form.dateTimeReceivedByReroutedOffice = null
          form.dateTimeReceivedByReroutedOfficeTime = ''
        }
      } else {
        // User is NOT a rerouted recipient - show the latest receipt (read-only view)
        const latestReceipt = [...newDoc.rerouted_receipts].sort((a, b) => {
          const dateA = new Date(a.updated_at || a.created_at).getTime()
          const dateB = new Date(b.updated_at || b.created_at).getTime()
          return dateB - dateA
        })[0]

        if (latestReceipt) {
          form.dateTimeReceivedByReroutedOffice = latestReceipt.date_received
            ? new Date(latestReceipt.date_received)
            : null
          form.dateTimeReceivedByReroutedOfficeTime = latestReceipt.time_received || ''
        } else {
          form.dateTimeReceivedByReroutedOffice = null
          form.dateTimeReceivedByReroutedOfficeTime = ''
        }
      }
    } else {
      // No rerouted receipts exist
      form.dateTimeReceivedByReroutedOffice = null
      form.dateTimeReceivedByReroutedOfficeTime = ''
    } // Check if document was rerouted to current user's office

    // EditDocumentDrawer.vue (~ line 905 inside the watcher)

    // ... (Existing code up to isOriginalFinalActionDesk)
    // The local definitions below must be present inside the watcher's function body:

    // Check if document was rerouted to current user's office
    const docReroutedOffices = newDoc.rerouted?.office_rerouted
    const reroutedOffices = toArray(docReroutedOffices).map((office) => office.toUpperCase())
    const isReroutedToMe = reroutedOffices.includes(currentUserDept) // <-- Local definition is crucial here

    // Check if user is in the original final action offices
    const docFinalActionOffices = newDoc.oard?.final_action_office
    const finalOffices = toArray(docFinalActionOffices).map((office) => office.toUpperCase())
    const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept) // <-- Local definition is crucial here

    // --- FINAL ACTION HISTORY LOADING (FIXED & CONSOLIDATED LOGIC) ---
    const allHistories = newDoc.final_action_history || []

    // 1. Determine if the current user is an active editor (Original, Rerouted, OR RSCIG Bypass)
    const isCurrentUserActiveEditor =
      isReroutedToMe || isOriginalFinalActionDesk || (isUserRscig.value && isRscigBypass.value)

    // 2. Find the current user's LATEST specific history entry (for editing)
    const myOfficeHistoryRecords = allHistories
      .filter((history) => history.office_name?.toUpperCase().trim() === currentUserDept)
      .sort((a, b) => getSortableTime(b) - getSortableTime(a))

    const myOfficeHistory = myOfficeHistoryRecords.length > 0 ? myOfficeHistoryRecords[0] : null

    // 3. Find the single LATEST record that contains actual completion data from ANY office (for read-only viewers)
    const latestValidHistory = [...allHistories]
      .filter(
        (history) =>
          history.date_received_by_final_action_office ||
          history.instructions_for_final_action ||
          history.document_type ||
          history.no_compliance === true ||
          history.no_compliance === 'true' ||
          history.no_compliance === 1,
      )
      .sort((a, b) => getSortableTime(b) - getSortableTime(a))[0]

    let historyToDisplay = null

    if (isCurrentUserActiveEditor) {
      // 🔥 FIX: If the user is an editor (RSCIG, ARD MS, ARD TS, Rerouted),
      // we MUST only show THEIR specific history, even if it's null (to allow new input).
      historyToDisplay = myOfficeHistory
    } else if (latestValidHistory) {
      // Only non-editors (ORED/HEA, non-assigned offices) should see the global latest action for reference.
      historyToDisplay = latestValidHistory
    }
    // ----------------------------------------------------------------------

    if (historyToDisplay) {
      const finalActionDateTime = historyToDisplay.date_received_by_final_action_office
      const finalActionTime = historyToDisplay.time_received_by_final_action_office

      if (finalActionDateTime) {
        const dateTime = new Date(finalActionDateTime)
        if (!isNaN(dateTime.getTime())) {
          form.dateTimeReceivedByFinalAction = dateTime
          form.dateTimeReceivedByFinalActionTime =
            finalActionTime || dateTime.toTimeString().slice(0, 5)
        }
      } else {
        form.dateTimeReceivedByFinalAction = null
        form.dateTimeReceivedByFinalActionTime = finalActionTime || null
      }

      form.noComplianceRequired =
        historyToDisplay.no_compliance === true ||
        historyToDisplay.no_compliance === 'true' ||
        historyToDisplay.no_compliance === 1

      form.instructionsForFinalAction = historyToDisplay.instructions_for_final_action || ''
      form.instructionType = historyToDisplay.document_type || ''
    } else {
      // CRITICAL: If historyToDisplay is null (e.g., RSCIG hasn't saved yet), clear the form for new input.
      form.dateTimeReceivedByFinalAction = null
      form.dateTimeReceivedByFinalActionTime = null
      form.noComplianceRequired = false
      form.instructionsForFinalAction = ''
      form.instructionType = ''
    }
    if (newDoc.document_approval) {
      form.dateTimeReceivedByOardApproval = newDoc.document_approval.date_received_by_oard_approval
        ? new Date(newDoc.document_approval.date_received_by_oard_approval)
        : null
      form.timeReceivedByOardApproval =
        newDoc.document_approval.time_received_by_oard_approval || ''

      form.oardDateReturnedForRevision = newDoc.document_approval
        .oard_date_returned_to_action_office_for_revision
        ? new Date(newDoc.document_approval.oard_date_returned_to_action_office_for_revision)
        : null
      form.dateReceivedByOardAfterRevision = newDoc.document_approval
        .date_received_by_oard_after_revision
        ? new Date(newDoc.document_approval.date_received_by_oard_after_revision)
        : null

      form.dateTimeReceivedByOred = newDoc.document_approval.date_received_by_ored
        ? new Date(newDoc.document_approval.date_received_by_ored)
        : null
      form.timeReceivedByOred = newDoc.document_approval.time_received_by_ored || ''
      form.oredDateReturnedForRevision = newDoc.document_approval
        .ored_date_returned_to_action_office_for_revision
        ? new Date(newDoc.document_approval.ored_date_returned_to_action_office_for_revision)
        : null
      form.dateReceivedByOredAfterRevision = newDoc.document_approval
        .date_received_by_ored_after_revision
        ? new Date(newDoc.document_approval.date_received_by_ored_after_revision)
        : null

      form.dateTimeReleasedToActionOffice = newDoc.document_approval.date_released_to_action_office
        ? new Date(newDoc.document_approval.date_released_to_action_office)
        : null
      form.timeReleasedToActionOffice =
        newDoc.document_approval.time_released_to_action_office || ''
    } else {
      // ✅ Reset when no document_approval exists
      form.dateTimeReceivedByOardApproval = null
      form.timeReceivedByOardApproval = ''
      form.oardDateReturnedForRevision = null
      form.dateReceivedByOardAfterRevision = null
      form.dateTimeReceivedByOred = null
      form.timeReceivedByOred = ''
      form.oredDateReturnedForRevision = null
      form.dateReceivedByOredAfterRevision = null
      form.dateTimeReleasedToActionOffice = null
      form.timeReleasedToActionOffice = ''
    }
// Around line 1048-1135 in the watcher
if (
  newDoc.uploading_of_final_action_history &&
  Array.isArray(newDoc.uploading_of_final_action_history) &&
  newDoc.uploading_of_final_action_history.length > 0
) {
  const currentUserDept = userDeptValue.toUpperCase().trim()

  // Check if current user is authorized to upload (final action desk or rerouted recipient)
  const finalOfficesRaw = newDoc.oard?.final_action_office || '[]'
  const finalOffices = toArray(finalOfficesRaw).map((office) => office.toUpperCase())
  const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept)

  const reroutedOfficesRaw = newDoc.rerouted?.office_rerouted || '[]'
  const reroutedOffices = toArray(reroutedOfficesRaw).map((office) => office.toUpperCase())
  const isReroutedDesk = reroutedOffices.includes(currentUserDept)

  // RSCIG Bypass authorization check
  const referredOfficesRaw = newDoc.referred_office || '[]'
  const referredOffices = toArray(referredOfficesRaw).map((office) => office.toUpperCase())
  const isRscigBypassActive = currentUserDept === 'RSCIG' && referredOffices.includes('RSCIG')

  // 🔥 NEW: Check if this office rerouted the document away
  const hasReroutedAway = !isReroutedDesk && isOriginalFinalActionDesk && reroutedOffices.length > 0

  // Current authorization status (can upload NOW)
  const isCurrentlyAuthorizedToUpload = (isOriginalFinalActionDesk || isReroutedDesk || isRscigBypassActive) && !hasReroutedAway

  // Get user's own records
  const myOfficeRecords = newDoc.uploading_of_final_action_history.filter((record) => {
    const recordOffice = record.office_name?.toUpperCase().trim()
    return recordOffice === currentUserDept
  })

  const myLatestRecord = myOfficeRecords.sort((a, b) => {
    return (
      new Date(b.updated_at || b.created_at).getTime() -
      new Date(a.updated_at || a.created_at).getTime()
    )
  })[0]

  // Get the most recent upload from ANY office (for non-authorized viewers)
  const latestAnyOfficeRecord = [...newDoc.uploading_of_final_action_history].sort((a, b) => {
    return (
      new Date(b.updated_at || b.created_at).getTime() -
      new Date(a.updated_at || a.created_at).getTime()
    )
  })[0]

  // 🔥 FIX: Determine what to display based on authorization and history
  let recordToDisplay = null

  if (myLatestRecord) {
    // SCENARIO 1: Current user has uploaded before - ALWAYS show their data (even if rerouted)
    recordToDisplay = myLatestRecord
    
    if (hasReroutedAway) {
      console.log("👁️ User rerouted document - showing their upload (read-only):", currentUserDept)
    } else {
      console.log("✅ Loading user's own upload:", currentUserDept)
    }
  } else if (isCurrentlyAuthorizedToUpload) {
    // SCENARIO 2: User is currently authorized and hasn't uploaded yet - CLEAR for new upload
    console.log("🆕 Authorized user with no upload - clearing for new input:", currentUserDept)
    recordToDisplay = null // Will trigger clearing below
  } else if (latestAnyOfficeRecord) {
    // SCENARIO 3: User is NOT currently authorized (ORED, ARD, or rerouted away without upload)
    recordToDisplay = latestAnyOfficeRecord
    console.log('👁️ Non-authorized user - showing latest upload from:', latestAnyOfficeRecord.office_name)
  }

  // Apply the display logic
  if (recordToDisplay) {
    // Load data from the record
    form.uploadingFinalAction.dateReleased = recordToDisplay.date_released
      ? new Date(recordToDisplay.date_released)
      : null

    // Parse mode of release
    try {
      const modeData = recordToDisplay.mode_of_release
      let parsedMode = []
      if (typeof modeData === 'string') {
        parsedMode = JSON.parse(modeData || '[]')
      } else if (Array.isArray(modeData)) {
        parsedMode = modeData
      }
      form.uploadingFinalAction.mode = Array.isArray(parsedMode)
        ? parsedMode
        : [parsedMode].filter(Boolean)
    } catch (e) {
      console.error('Error parsing mode_of_release:', e)
      form.uploadingFinalAction.mode = []
    }

    // Load document name
    form.uploadingFinalAction.finalActionDocumentName = recordToDisplay.final_action_document
      ? recordToDisplay.final_action_document.split('/').pop() || 'Document'
      : ''
    form.uploadingFinalAction.finalActionDocument = recordToDisplay.final_action_document || null
  } else {
    // Clear fields (for currently authorized users with no upload)
    console.log('❌ Clearing upload fields for:', currentUserDept)
    form.uploadingFinalAction.dateReleased = null
    form.uploadingFinalAction.mode = []
    form.uploadingFinalAction.finalActionDocumentName = ''
    form.uploadingFinalAction.finalActionDocument = null
  }
} else {
  // No upload history exists at all
  console.log('❌ No upload history - clearing fields')
  form.uploadingFinalAction.dateReleased = null
  form.uploadingFinalAction.mode = []
  form.uploadingFinalAction.finalActionDocumentName = ''
  form.uploadingFinalAction.finalActionDocument = null
}
  },
  { immediate: true, deep: true },
)

const submitForm = async () => {
  if (!validateForm()) {
    console.error('Form validation failed.')
    isFormDirtyWithErrors.value = true
    const firstErrorKey = Object.keys(validation).find(
      (key) => validation[key as keyof ValidationState],
    )
    if (firstErrorKey) {
      // Prefer the element ID if available (DatePickers often have them)
      const el =
        document.getElementById(firstErrorKey) ||
        document.querySelector(`[id*="${firstErrorKey}"]`) ||
        document.querySelector(`[name*="${firstErrorKey}"]`) ||
        document.querySelector(`[class*="${firstErrorKey}"]`)
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' })
      }
    }
    return
  }

  // Validation passed, reset the dirty flag
  isFormDirtyWithErrors.value = false

  // FIX 4: Safety check for Document ID before submission (prevents "Document not found" error)
  if (!props.document.incoming_initial_id) {
    toast.addToast({
      title: 'Error',
      description: 'Cannot save. Document ID is missing.',
      type: 'error',
    })
    return
  }

  isLoading.value = true
  try {
    const getValueOrNull = (value: any) =>
      value === '' || value === null || (Array.isArray(value) && value.length === 0) ? null : value

    const getArrayOrNull = (value: any) => (value && value.length > 0 ? value : null)

    const formatDate = (date: any): string => {
      if (!date) return ''
      if (date instanceof Date && !isNaN(date.getTime())) {
        return date.toISOString().split('T')[0]
      }
      if (typeof date === 'string') {
        const parsed = new Date(date)
        if (!isNaN(parsed.getTime())) {
          return parsed.toISOString().split('T')[0]
        }
      }
      return ''
    }

    // Build FormData
    const formData = new FormData()

    // Enhanced status calculation for ORED actions
    let documentStatusUpdate = props.document.status

    if (isUserOred.value) {
      const referredOffices = form.referredTo || []
      const isReferredToMGBOrEMB = referredOffices.some((office) => ['MGB', 'EMB'].includes(office))

      // Set release date/time automatically for MGB/EMB referral
      if (
        isReferredToMGBOrEMB &&
        (!form.dateTimeReleasedToBureaus || !form.dateTimeReleasedToBureausTime)
      ) {
        const now = new Date()
        form.dateTimeReleasedToBureaus = now
        const hours = String(now.getHours()).padStart(2, '0')
        const minutes = String(now.getMinutes()).padStart(2, '0')
        form.dateTimeReleasedToBureausTime = `${hours}:${minutes}`
      }

      // Update status based on referral and release date
      const hasReleaseDate =
        !!form.dateTimeReleasedToBureaus && !!form.dateTimeReleasedToBureausTime

      if (isReferredToMGBOrEMB && hasReleaseDate) {
        documentStatusUpdate = 'CLOSED_MGB_EMB'
      } else if (!isReferredToMGBOrEMB && props.document.status === 'CLOSED_MGB_EMB') {
        documentStatusUpdate = 'OPEN'
        // Clear release date/time when reopening
        form.dateTimeReleasedToBureaus = null
        form.dateTimeReleasedToBureausTime = ''
      }
    }

    // Build complete payload object
    const payload = {
      // Document status
      status: documentStatusUpdate,

      // Common Fields
      document_no: getValueOrNull(form.documentNo),
      receiving_office: getValueOrNull(form.receivingOffice),
      date_received: formatDate(form.dateReceived),
      time_received: getValueOrNull(form.timeReceived),
      document_deadline: formatDate(form.documentDeadline),
      arta_deadline: formatDate(form.artaDeadline),
      document_classification: getValueOrNull(form.documentClassification),
      subject: getValueOrNull(form.subject),
      senderName: getValueOrNull(form.senderName),
      original_document: getValueOrNull(form.originalDocumentPath),

      // ORED Fields
      referred_office: JSON.stringify(form.referredTo),
      remarks_from_ored_or_hea: getValueOrNull(form.remarksFromOredOrHea),
      red_instructions_type: JSON.stringify(form.redInstructions),
      red_instructions_remarks: getValueOrNull(form.redInstructionsTimestamp),
      date_received_by_ored_or_hea: formatDate(form.dateTimeReceivedByOredOrHea),
      time_received_by_ored_or_hea: getValueOrNull(form.timeReceivedByOredOrHea),
      date_released_to_bureaus: formatDate(form.dateTimeReleasedToBureaus),
      time_released_to_bureaus: getValueOrNull(form.dateTimeReleasedToBureausTime),

      // OARD Fields
      date_received_by_oard: formatDate(form.dateTimeReceivedByOard),
      time_received_by_oard: getValueOrNull(form.dateTimeReceivedByOardTime),
      final_action_office: JSON.stringify(form.finalActionOffice),
      ard_instructions: getValueOrNull(form.ardInstructions),

      // Final Action Fields
      date_received_by_final_action_office: formatDate(form.dateTimeReceivedByFinalAction),
      time_received_by_final_action_office: getValueOrNull(form.dateTimeReceivedByFinalActionTime),
      no_compliance: form.noComplianceRequired,
      instructions_for_final_action: getValueOrNull(form.instructionsForFinalAction),
      document_type: getValueOrNull(form.instructionType),

      // Rerouting Fields
      date_rerouted: formatDate(form.dateTimeDocumentRerouted),
      time_rerouted: getValueOrNull(form.dateTimeDocumentReroutedTime),
      office_rerouted: JSON.stringify(form.reRoutedTo),
      date_received_by_rerouted_office: formatDate(form.dateTimeReceivedByReroutedOffice),
      time_received_by_rerouted_office: getValueOrNull(form.dateTimeReceivedByReroutedOfficeTime),

      // Approval Fields
      date_received_by_oard_approval: formatDate(form.dateTimeReceivedByOardApproval),
      time_received_by_oard_approval: getValueOrNull(form.timeReceivedByOardApproval),
      oard_date_returned_to_action_office_for_revision: formatDate(
        form.oardDateReturnedForRevision,
      ),
      date_received_by_oard_after_revision: formatDate(form.dateReceivedByOardAfterRevision),
      date_received_by_ored: formatDate(form.dateTimeReceivedByOred),
      time_received_by_ored: getValueOrNull(form.timeReceivedByOred),
      ored_date_returned_to_action_office_for_revision: formatDate(
        form.oredDateReturnedForRevision,
      ),
      date_received_by_ored_after_revision: formatDate(form.dateReceivedByOredAfterRevision),
      date_released_to_action_office: formatDate(form.dateTimeReleasedToActionOffice),
      time_released_to_action_office: getValueOrNull(form.timeReleasedToActionOffice),
    }

    // Append all payload fields to FormData
    Object.entries(payload).forEach(([key, value]) => {
      if (value !== null && value !== undefined) {
        formData.append(key, value)
      }
    })

    // Handle Final Action Upload
    if (form.uploadingFinalAction) {
      if (form.uploadingFinalAction.dateReleased) {
        formData.append('date_released', formatDate(form.uploadingFinalAction.dateReleased))
      }

      if (form.uploadingFinalAction.mode && form.uploadingFinalAction.mode.length > 0) {
        formData.append('mode_of_release', JSON.stringify(form.uploadingFinalAction.mode))
      }

      if (form.uploadingFinalAction.finalActionDocument instanceof File) {
        formData.append('final_action_document', form.uploadingFinalAction.finalActionDocument)
      }
    }

    // Add PUT method override
    formData.append('_method', 'PUT')

    // Make single API request with complete payload
    const response = await apiClient.post(
      `/dms/documents/${props.document.incoming_initial_id}`,
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      },
    )

    if (response.data) {
      toast.addToast({
        title: 'Success',
        description: 'Document updated successfully',
        type: 'success',
      })

      emit('documentUpdated')
      formSubmitted.value = true
    }
  } catch (error: any) {
    console.error('Error updating document:', error)
    const errorData = error.response?.data

    // 1. Clear previous field validations
    Object.keys(validation).forEach((key) => {
      validation[key as keyof ValidationState] = ''
    })

    let hasInlineError = false

    // Check if validation errors were returned by the server (422 response)
    if (errorData?.errors) {
      // 2. Iterate through returned errors and populate the Vue validation state
      for (const key in errorData.errors) {
        if (Object.prototype.hasOwnProperty.call(errorData.errors, key)) {
          const fieldErrors = errorData.errors[key]

          // Check if this field has a corresponding validation key in our form
          if (validation[key as keyof ValidationState] !== undefined && fieldErrors.length > 0) {
            validation[key as keyof ValidationState] = fieldErrors[0]
            hasInlineError = true
          }
        }
      }

      // 3. If we successfully mapped errors to fields, DON'T show toast
      if (hasInlineError) {
        // --- EAGER VALIDATION TRIGGER (Server Error) ---
        isFormDirtyWithErrors.value = true
        // ------------------------------------------------
        // Scroll to the first error field
        const firstErrorKey = Object.keys(validation).find(
          (key) => validation[key as keyof ValidationState],
        )
        if (firstErrorKey) {
          const el =
            document.getElementById(firstErrorKey) ||
            document.querySelector(`[id*="${firstErrorKey}"]`) ||
            document.querySelector(`[name*="${firstErrorKey}"]`) ||
            document.querySelector(`[class*="${firstErrorKey}"]`)
          if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' })
          }
        }
        return // Exit early - don't show toast
      }
    }

    // 4. If we reach here, show toast for non-field errors or unmapped errors
    let errorMessage = errorData?.message || 'Failed to update document'

    if (errorData?.error) {
      errorMessage = errorData.error
    } else if (errorData?.errors) {
      // Fallback: collect all error messages for unmapped fields
      const allErrors: string[] = []
      for (const key in errorData.errors) {
        if (Object.prototype.hasOwnProperty.call(errorData.errors, key)) {
          allErrors.push(...errorData.errors[key])
        }
      }
      if (allErrors.length > 0) {
        errorMessage = allErrors.join('; ')
      }
    }

    toast.addToast({
      title: 'Error',
      description: errorMessage,
      type: 'error',
    })
  } finally {
    isLoading.value = false
  }
}

const generatePdf = () => {
  if (createdDocumentId.value) {
    const url = `/dms/documents/print/${createdDocumentId.value}`
    window.open(`${apiClient.defaults.baseURL}${url}`, '_blank')
  } else {
    console.error('No document ID available for printing.')
  }
}

const openOriginalDocument = () => {
  if (form.originalDocumentPath) {
    const baseURL = 'http://localhost/DMS10/r10api/storage'
    const documentPath = form.originalDocumentPath.replace(/^\//, '')
    const url = `${baseURL}/${documentPath}`
    window.open(url, '_blank')
  } else {
    toast.addToast({
      title: 'Error',
      description: 'No original document available',
      type: 'error',
    })
  }
}

const redInstructionsList = [
  'For Dissemination',
  'For Compliance',
  'For Discussion',
  'For Appropriate Action',
  'For Record/File/Reference',
  'For Review/Evaluation/Recommendation',
]

// --- START NEW ROUTING LOGIC DEFINITIONS ---
const ARD_MS_FINAL_ACTION_GROUP = [
  'Admin Division',
  'Finance Division',
  'Legal Division',
  'PMD',
  'RSCIG',
]

const ARD_TS_FINAL_ACTION_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-Task Force']

const finalActionOffices = Array.from(
  new Set([...ARD_MS_FINAL_ACTION_GROUP, ...ARD_TS_FINAL_ACTION_GROUP]),
)

const isDocumentPermanentlyClosed = computed(() => {
  return props.document && props.document.status === 'CLOSED_MGB_EMB'
})

// EditDocumentDrawer.vue (after isMyOfficeComplianceFinished)

const isMyOfficeUploadFinished = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase().trim()
  const myUploadHistory = props.document.uploading_of_final_action_history?.filter(
    (history) => history.office_name?.toUpperCase().trim() === currentUserDept,
  )

  if (!myUploadHistory || myUploadHistory.length === 0) {
    return false
  }

  // Sort to get the latest record
  const latestMyUpload = myUploadHistory.sort(
    (a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime(),
  )[0]

  // Check if all required fields for a "completed upload" are present
  const isComplete =
    !!latestMyUpload.final_action_document &&
    !!latestMyUpload.date_released &&
    !!latestMyUpload.mode_of_release

  return isComplete
})
/**
 * Checks if the logged-in user's department matches the document's receiving_office.
 */
const isUserOriginalReceiver = computed(() => {
  if (isDocumentPermanentlyClosed.value) return false // Master lock
  if (!props.document.receiving_office || !userDepartment.value) return false
  return props.document.receiving_office.toUpperCase() === userDepartment.value.toUpperCase()
})

/**
 * Determines if the Common Fields (senderName, dateReceived, etc.) should be disabled.
 */
const areCommonFieldsDisabled = computed(() => {
  if (isMyOfficeUploadFinished.value) return true // Office-specific lock
  if (isDocumentPermanentlyClosed.value) return true // Master lock
  return !isUserOriginalReceiver.value
})

/**
 * Determines if ORED-specific fields are editable.
 */
const canEditOredFields = computed(() => {
  if (isMyOfficeUploadFinished.value) return false // Office-specific lock
  if (isDocumentPermanentlyClosed.value) return false // Master lock
  return isUserOred.value
})
const isClosingOfficeSelected = computed(() => {
  return form.referredTo.includes('MGB') || form.referredTo.includes('EMB')
})

const isRscigBypass = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase()
  const referredOffices = toArray(props.document.referred_office).map((office) =>
    office.toUpperCase(),
  )

  // 1. RSCIG must be the current user
  const isUserRscigAndReferred = currentUserDept === 'RSCIG' && referredOffices.includes('RSCIG')

  // MODIFIED LOGIC: Allow if RSCIG is referred, regardless of ARD MS/TS status
  return isUserRscigAndReferred
})

// Check if current user is RSCIG
const isUserRscig = computed(() => {
  return userDepartment.value.toUpperCase() === 'RSCIG'
})

const isNewlyReceivedByActionDesk = computed(() => {
  // 1. Must be the target of a reroute or the original final action desk
  if (!isUserFinalActionDesk.value) return false

  const currentUserDept = userDepartment.value.toUpperCase() // 2. Get the rerouted offices (if any)

  const docReroutedOffices = props.document.rerouted?.office_rerouted
  const reroutedOffices = toArray(docReroutedOffices).map((office) => office.toUpperCase()) // 3. Check if user is in the rerouted list

  const isUserInReroutedList = reroutedOffices.includes(currentUserDept) // 4. If this user is in the rerouted list, check if THEY specifically have already filled in data

  if (isUserInReroutedList) {
    const histories = props.document.finalActionHistory || [] // Check if THIS office has already created a history entry

    const hasMyOfficeEntry = histories.some(
      (history) => history.office_name?.toUpperCase() === currentUserDept,
    ) // If MY office has no entry yet, this is a new receipt

    return !hasMyOfficeEntry
  } // 5. If not rerouted, check the original final action office

  const docFinalActionOffices = props.document.oard?.final_action_office
  const finalOffices = toArray(docFinalActionOffices).map((office) => office.toUpperCase())
  const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept)

  if (isOriginalFinalActionDesk) {
    const histories = props.document.finalActionHistory || [] // Check if THIS office has already filled in their data

    const hasMyOfficeEntry = histories.some(
      (history) => history.office_name?.toUpperCase() === currentUserDept,
    )

    return !hasMyOfficeEntry
  }

  return false
})
const isCurrentUserAReroutedRecipient = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase()
  const docReroutedOffices = props.document.rerouted?.office_rerouted

  if (!docReroutedOffices) return false

  const reroutedOffices = toArray(docReroutedOffices).map((office) => office.toUpperCase())
  return reroutedOffices.includes(currentUserDept)
})

const isMyRerouteReceiptPending = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase().trim()
  const isRecipient = isCurrentUserAReroutedRecipient.value

  if (!isRecipient) return false

  // Check if THIS specific office has already recorded their receipt
  const hasMyOfficeReceipt = (props.document.rerouted_receipts || []).some(
    (receipt) => receipt.office_name?.toUpperCase().trim() === currentUserDept,
  )

  return !hasMyOfficeReceipt
})

const areReroutedReceiptFieldsDisabled = computed(() => {
  return !isCurrentUserAReroutedRecipient.value
})

/**
 * Checks if the logged-in user's department is the currently designated Rerouted Office.
 */
const isUserReroutedDesk = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase() // Check if props.document.rerouted exists and has an office_rerouted property

  const docReroutedOffices = props.document.rerouted?.office_rerouted

  if (!docReroutedOffices) return false // We must parse the array string if it exists

  const reroutedOffices = toArray(docReroutedOffices).map((office) => office.toUpperCase()) // Returns true if the user's department is included in the list of designated rerouted offices

  return reroutedOffices.includes(currentUserDept)
})

/**
 * Checks if the logged-in user's department is the designated Final Action Office OR the Rerouted Desk.
 */
const isUserFinalActionDesk = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase() // Check if props.document.oard exists and has a final_action_office property

  const docFinalActionOffices = props.document.oard?.final_action_office

  let isOriginalFinalActionDesk = false
  if (docFinalActionOffices) {
    const finalOffices = toArray(docFinalActionOffices).map((office) => office.toUpperCase())
    isOriginalFinalActionDesk = finalOffices.includes(currentUserDept)
  } // Authorization is granted if they were the original Final Action Desk OR if they are the current Rerouted Desk.

  return isOriginalFinalActionDesk || isUserReroutedDesk.value
})

// editdocumentdrawer.vue (~ line 898)
// EditDocumentDrawer.vue (around line 945)

const isFinalActionOfficeDisabled = computed(() => {
  if (isDocumentPermanentlyClosed.value) return true // Master lock

  // ✅ UPDATE 3: Disable selection if RSCIG bypass is active.
  if (isRscigBypass.value) return true

  const currentUserDept = userDepartment.value.toUpperCase()
  const referredTo = form.referredTo.map((office) => office.toUpperCase())

  if (isUserOred.value) return true // ORED is blocked from selecting final action offices

  // FIX: Determine if the current user is an ARD office AND the document was referred to EITHER ARD MS OR ARD TS.
  const isTargetOffice = ['ARD MS', 'ARD TS'].includes(currentUserDept)

  // We check if the current user's department (e.g., ARD TS) is one of the referred offices.
  const isReferredToCurrentUser = referredTo.includes(currentUserDept)

  // Disabled if not an ARD office, or if the document wasn't explicitly referred to this ARD office.
  if (!isTargetOffice || !isReferredToCurrentUser) {
    return true
  }

  return false // Allow the designated ARD office to access their fields
})

const allowedFinalActionOffices = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase()
  const referredTo = form.referredTo.map((office) => office.toUpperCase()) // ORED can't select any offices

  if (isUserOred.value) {
    return []
  } // Must be ARD MS or ARD TS and must be referred to

  if (!['ARD MS', 'ARD TS'].includes(currentUserDept) || !referredTo.includes(currentUserDept)) {
    return []
  } // Return appropriate office group based on user department

  if (currentUserDept === 'ARD MS') {
    return ARD_MS_FINAL_ACTION_GROUP
  } else if (currentUserDept === 'ARD TS') {
    return ARD_TS_FINAL_ACTION_GROUP
  }

  return []
})

const isUserActiveFinalActionAssignee = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase().trim()

  const docFinalActionOffices = props.document.oard?.final_action_office
  const finalOffices = toArray(docFinalActionOffices).map((office) => office.toUpperCase())
  const isOriginallyAssigned = finalOffices.includes(currentUserDept)

  const docReroutedOffices = props.document.rerouted?.office_rerouted
  const reroutedOffices = toArray(docReroutedOffices).map((office) => office.toUpperCase())
  const isReroutedRecipient = reroutedOffices.includes(currentUserDept)

  return isOriginallyAssigned || isReroutedRecipient || isUserFinalActionDesk.value
})

const isMyOfficeComplianceFinished = computed(() => {
  const currentUserDept = userDepartment.value.toUpperCase().trim()

  const myHistory = props.document.final_action_history?.filter(
    (history) => history.office_name?.toUpperCase().trim() === currentUserDept,
  )

  if (!myHistory || myHistory.length === 0) {
    return false
  }

  const latestMyHistory = myHistory.sort(
    (a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime(),
  )[0]

  const isNoCompliance =
    latestMyHistory.no_compliance === true ||
    latestMyHistory.no_compliance === 'true' ||
    latestMyHistory.no_compliance === 1

  return isNoCompliance
})

const areFinalActionCompletionFieldsDisabled = computed(() => {
  if (isMyOfficeUploadFinished.value) return true // Office-specific lock
  if (isDocumentPermanentlyClosed.value) return true
  if (isMyOfficeComplianceFinished.value) return true

  if (isUserRscig.value && isRscigBypass.value) {
    return false
  }

  if (isUserActiveFinalActionAssignee.value) {
    return false
  }

  return true
})

const areOardRoutingFieldsDisabled = computed(() => {
  if (isMyOfficeUploadFinished.value) return true // Office-specific lock
  if (isDocumentPermanentlyClosed.value) return true // Master lock

  if (isRscigBypass.value) {
    return true
  }

  const currentUserDept = userDepartment.value.toUpperCase()
  const referredTo = form.referredTo.map((office) => office.toUpperCase())

  const isActionOffice = ['ARD MS', 'ARD TS'].includes(currentUserDept)

  if (!isActionOffice) {
    return true
  }

  const isReferredToCurrentUser = referredTo.includes(currentUserDept)

  return !isReferredToCurrentUser
})

const isFinalActionCompletedForApprovalFlow = computed(() => {
  return (
    !!form.dateTimeReceivedByFinalAction &&
    !!form.dateTimeReceivedByFinalActionTime &&
    !!form.instructionsForFinalAction &&
    (!!form.instructionType || form.noComplianceRequired)
  )
})

const canEditOardApprovalSection = computed(() => {
  if (isDocumentPermanentlyClosed.value) {
    return false // Master lock
  }
  const currentUserDept = userDepartment.value.toUpperCase()
  const isOardUser = ['ARD MS', 'ARD TS'].includes(currentUserDept)

  return isOardUser && isFinalActionCompletedForApprovalFlow.value
})

const canEditOredApprovalSection = computed(() => {
  if (isDocumentPermanentlyClosed.value) {
    return false
  }
  const isOredUser = isUserOred.value

  return isOredUser && !!form.dateTimeReceivedByOardApproval && !!form.timeReceivedByOardApproval
})

const canEditFinalReleaseField = computed(() => {
  if (isDocumentPermanentlyClosed.value) {
    return false // Master lock
  }

  const isOredUser = isUserOred.value

  // Final Release is enabled if the user is ORED AND ORED's initial receipt in the approval flow is filled.
  return isOredUser && !!form.dateTimeReceivedByOred && !!form.timeReceivedByOred
})
const canAccessUploadSection = computed(() => {
  // Block if document is permanently closed
  if (isDocumentPermanentlyClosed.value) return false

  // 🔥 FIX: Add RSCIG Bypass authorization
  const isRscigBypassActive = isUserRscig.value && isRscigBypass.value

  // Only Final Action, Rerouted offices, OR RSCIG Bypass can access
  const isAuthorizedOffice =
    isUserFinalActionDesk.value || isCurrentUserAReroutedRecipient.value || isRscigBypassActive

  if (!isAuthorizedOffice) return false

  return true
})

const canUploadFinalAction = computed(() => {
  if (isMyOfficeUploadFinished.value) return false
  if (isDocumentPermanentlyClosed.value) return false
  if (isMyOfficeComplianceFinished.value && !isRscigBypass.value) return false

  // RSCIG bypass can always upload
  const isRscigBypassActive = isUserRscig.value && isRscigBypass.value
  if (isRscigBypassActive) {
    return true
  }

  const currentUserDept = userDepartment.value.toUpperCase()
  const docReroutedOffices = props.document.rerouted?.office_rerouted
  const reroutedOffices = toArray(docReroutedOffices).map((office) => office.toUpperCase())
  const docFinalActionOffices = props.document.oard?.final_action_office
  const finalOffices = toArray(docFinalActionOffices).map((office) => office.toUpperCase())
  const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept)
  const isReroutedRecipient = reroutedOffices.includes(currentUserDept)

  // 🔥 CRITICAL FIX: Check approval flow from BOTH form AND document data
  const hasApprovalFlowStarted =
    (!!form.dateTimeReceivedByOardApproval && !!form.timeReceivedByOardApproval) ||
    (!!props.document.document_approval?.date_received_by_oard_approval && 
     !!props.document.document_approval?.time_received_by_oard_approval)

  // 🔥 FIX: If approval flow started, ORED MUST release before anyone can upload
  if (hasApprovalFlowStarted) {
    // Check ORED release from BOTH sources
    const hasOredReleasedDocument =
      (!!form.dateTimeReleasedToActionOffice && !!form.timeReleasedToActionOffice) ||
      (!!props.document.document_approval?.date_released_to_action_office && 
       !!props.document.document_approval?.time_released_to_action_office)
    
    if (!hasOredReleasedDocument) {
      console.log('❌ Upload blocked: ORED has not released the document yet', {
        currentUser: currentUserDept,
        isReroutedRecipient,
        hasApprovalFlow: true,
        hasOredRelease: false
      })
      return false // ✅ Block upload until ORED releases
    }
  }

  // If rerouted recipient, allow upload (ONLY after approval check above)
  if (isReroutedRecipient) {
    console.log('✅ Rerouted office can upload', {
      currentUser: currentUserDept,
      hasApprovalFlow: hasApprovalFlowStarted,
      hasOredRelease: hasApprovalFlowStarted ? 'yes' : 'n/a'
    })
    return true
  }

  // If original desk but document was rerouted away, deny access
  if (isOriginalFinalActionDesk && reroutedOffices.length > 0) {
    console.log('❌ Original office lost access - document was rerouted', {
      currentUser: currentUserDept
    })
    return false
  }

  // If original final action desk, allow upload (after approval check above)
  if (isOriginalFinalActionDesk) {
    console.log('✅ Original final action office can upload', {
      currentUser: currentUserDept,
      hasApprovalFlow: hasApprovalFlowStarted,
      hasOredRelease: hasApprovalFlowStarted ? 'yes' : 'n/a'
    })
    return true
  }

  return false
})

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
  <Dialog :is-open="isOpen" type="drawer" title="Edit Document" position="bottom" :close-on-overlay-click="false"
    @close="handleClose" z-index="z-[10000]">
    <template #title-actions>
      <div v-if="!formSubmitted" class="flex items-center space-x-2">
        <button type="submit" form="document-form"
          class="relative flex items-center justify-start p-2 rounded-full text-gray-500 hover: group transition-all duration-300 ease-in-out"
          :disabled="isLoading">
          <span
            class="absolute left-1/2 -translate-x-1/3 top-8 left-full mt-2 hidden group-hover:block px-2 py-1 bg-gray-700 text-white text-xs rounded-md shadow-md whitespace-nowrap z-50">Save
            Changes</span>
          <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24">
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
      <form id="document-form" @submit.prevent="submitForm" class="space-y-4 md:space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4">
          <div class="flex items-center space-x-4 mb-4 lg:mb-0">
            <img src="/src/assets/DENRLOGO.png" alt="DENR Seal" class="h-20" />
            <div>
              <h2 class="text-lg sm:text-xl font-semibold">DOCUMENT</h2>
              <h2 class="text-lg sm:text-xl font-semibold">MONITORING</h2>
              <h2 class="text-lg sm:text-xl font-semibold">SYSTEM</h2>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 md:gap-4">
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Receiving Office:</label>
              <input type="text" v-model="form.receivingOffice" readonly
                class="w-full border-b bg-gray-100 cursor-not-allowed outline-none py-1 text-xs sm:text-sm" />
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Document No:</label>
              <input type="text" v-model="form.documentNo" readonly
                class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed" />
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Date Received:</label>
              <DatePicker v-model="form.dateReceived" id="dateReceived" :disabled="areCommonFieldsDisabled"
                :class="{ 'opacity-200 cursor-not-allowed': areCommonFieldsDisabled }" />
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Time Received:</label>
              <input type="time" v-model="form.timeReceived" :disabled="areCommonFieldsDisabled"
                :class="{ 'opacity-200 cursor-not-allowed bg-gray-100': areCommonFieldsDisabled }"
                class="w-full border h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm" />
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Document Deadline:</label>
              <DatePicker v-model="form.documentDeadline" id="documentDeadline" :disabled="areCommonFieldsDisabled"
                :class="{ 'opacity-200 cursor-not-allowed': areCommonFieldsDisabled }" />
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">ARTA Deadline:</label>
              <input type="text" :value="artaDeadline" readonly
                class="w-full border-b border-gray-400 bg-gray-50 outline-none py-1 text-xs sm:text-sm cursor-not-allowed text-center" />
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Document Classification:</label>
              <div class="flex flex-col space-y-2 border border-gray-300 rounded p-2"
                :class="{ 'opacity-200 cursor-not-allowed': areCommonFieldsDisabled }">
                <label class="flex items-center">
                  <input type="radio" name="docClass" value="confidential" v-model="form.documentClassification"
                    :disabled="areCommonFieldsDisabled" class="mr-2 accent-red-500" />
                  <span class="text-xs sm:text-sm">Confidential</span>
                </label>
                <label class="flex items-center">
                  <input type="radio" name="docClass" value="general" v-model="form.documentClassification"
                    :disabled="areCommonFieldsDisabled" class="mr-2 accent-red-500" />
                  <span class="text-xs sm:text-sm">General Circulation</span>
                </label>
              </div>
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">ORIGINAL DOCUMENT:</label>
              <div class="flex flex-col space-y-2 border border-gray-300 rounded p-2">
                <div v-if="form.originalDocumentPath" @click="openOriginalDocument"
                  class="flex items-center space-x-2 cursor-pointer hover:bg-gray-100 p-2 rounded">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" viewBox="0 0 20 20"
                    fill="currentColor">
                    <path fill-rule="evenodd"
                      d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z"
                      clip-rule="evenodd" />
                  </svg>
                  <span class="text-sm text-blue-600 hover:underline">
                    {{ form.originalDocumentPath.split('/').pop() }}
                  </span>
                </div>

                <div v-else class="text-sm text-gray-500 italic p-2">No document available</div>
              </div>
              <div>
                <label class="block text-xs sm:text-sm font-medium text-gray-700">RECEIVED BY:</label>
                <input type="text" :value="document.received_by_name || 'N/A'" readonly
                  class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed" />
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="order-2 lg:order-1">
            <div class="relative border border-gray-400 p-3 min-h-[180px] sm:min-h-[270px]"
              :class="{ 'border-red-500': validation.subject }">
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">SUBJECT:</label>
              <textarea v-model="form.subject" @input="handleSubjectInput" @focus="showSuggestions = true"
                @blur="handleSuggestionBlur" :disabled="areCommonFieldsDisabled" :class="{
                  'opacity-200 cursor-not-allowed bg-gray-100': areCommonFieldsDisabled,
                  'border-red-500': validation.subject, // Also apply to the textarea itself if needed, although the wrapping div handles the main border
                }" class="w-full h-full p-1 focus-within:ring-1 mt-6 sm:mt-7 text-xs sm:text-sm resize-none"
                rows="10"></textarea>

              <p v-if="validation.subject" class="text-red-500 text-xs mt-1">
                {{ validation.subject }}
              </p>
              <div v-if="showSuggestions && subjectSuggestions.length > 0"
                class="absolute z-50 w-full bg-white border rounded-md shadow-lg max-h-48 overflow-y-auto divide-y divide-gray-100">
                <div v-for="suggestion in subjectSuggestions" :key="suggestion"
                  @mousedown.prevent="selectSuggestion(suggestion)"
                  class="p-2 hover:bg-gray-100 cursor-pointer text-sm transition-colors duration-150 ease-in-out">
                  {{ suggestion }}
                </div>
              </div>
            </div>

            <div v-if="isLoadingSuggestions" class="absolute right-2 top-2 animate-spin text-gray-400">
              <svg class="w-4 h-4" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                <path class="opacity-75" fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
              </svg>
            </div>
          </div>
          <div class="order-1 lg:order-2 flex flex-col space-y-3">
            <div class="relative border p-3 min-h-[80px] flex-1 border-gray-400"
              :class="{ 'border-red-500': validation.senderName }">
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">NAME OF SENDER AND
                ADDRESS/OFFICE:</label>
              <textarea v-model="form.senderName" :disabled="areCommonFieldsDisabled"
                :class="{ 'opacity-200 cursor-not-allowed bg-gray-100': areCommonFieldsDisabled }"
                class="w-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm mt-6 sm:mt-7" rows="3"></textarea>
              <p v-if="validation.senderName" class="text-red-500 text-xs mt-1">
                {{ validation.senderName }}
              </p>
            </div>
            <div class="border border-gray-400 p-3" :class="{
              'border-red-500':
                validation.dateTimeReceivedByOredOrHea || validation.timeReceivedByOredOrHea,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY ORED/HEA:
                <span v-if="isUserOred" class="text-red-500">*</span>
              </label>

              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker v-model="form.dateTimeReceivedByOredOrHea" id="dateTimeReceivedByOredOrHea" class="flex-1"
                  :disabled="!canEditOredFields" :class="{
                    'opacity-200 cursor-not-allowed': !canEditOredFields,
                    'border-red-500': validation.dateTimeReceivedByOredOrHea,
                  }" />
                <input type="time" v-model="form.timeReceivedByOredOrHea" :disabled="!canEditOredFields" :class="{
                  'opacity-200 cursor-not-allowed bg-gray-100': !canEditOredFields,
                }"
                  class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm" />
              </div>

              <p v-if="validation.dateTimeReceivedByOredOrHea" class="text-red-500 text-xs mt-1">
                {{ validation.dateTimeReceivedByOredOrHea }}
              </p>
              <p v-else-if="validation.timeReceivedByOredOrHea" class="text-red-500 text-xs mt-1">
                {{ validation.timeReceivedByOredOrHea }}
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="order-1">
            <div class="border border-gray-400 p-3 min-h-[270px] sm:min-h-[320px]"
              :class="{ 'border-red-500': validation.remarksFromOredOrHea }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                REMARKS FROM THE ORED/HEA:
                <span v-if="isUserOred && validation.remarksFromOredOrHea" class="text-red-500">*</span>
              </label>

              <textarea v-model="form.remarksFromOredOrHea" :disabled="!canEditOredFields" :class="{
                'opacity-200 cursor-not-allowed bg-gray-100': !canEditOredFields,
                'border-red-500': validation.remarksFromOredOrHea,
              }"
                class="w-full h-full p-1 focus-within:ring-1 focus-within:ring-teal-500 resize-none text-xs sm:text-sm"
                rows="10"></textarea>

              <p v-if="validation.remarksFromOredOrHea" class="text-red-500 text-xs mt-1">
                {{ validation.remarksFromOredOrHea }}
              </p>
            </div>
          </div>
          <div class="order-2 space-y-3">
            <div class="border border-gray-400 p-3 min-h-[140px]" :class="{ 'border-red-500': validation.referredTo }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                REFERRED TO: <span v-if="canEditOredFields" class="text-red-500"></span>
              </label>

              <div class="grid grid-cols-3 gap-4" :class="{ 'opacity-200 cursor-not-allowed': !canEditOredFields }">
                <div class="space-y-2">
                  <label v-for="office in ['ARD MS', 'ARD TS']" :key="office" class="flex items-center">
                    <input type="checkbox" :value="office" v-model="form.referredTo"
                      :disabled="!canEditOredFields || isClosingOfficeSelected" class="mr-2 flex-shrink-0" />
                    <span class="text-xs sm:text-sm">{{ office }}</span>
                  </label>
                </div>

                <div class="space-y-2">
                  <label v-for="office in ['RSCIG', 'EMB']" :key="office" class="flex items-center">
                    <input type="checkbox" :value="office" v-model="form.referredTo" :disabled="!canEditOredFields || (office !== 'EMB' && isClosingOfficeSelected)
                      " class="mr-2 flex-shrink-0" />
                    <span class="text-xs sm:text-sm">{{ office }}</span>
                  </label>
                </div>

                <div class="space-y-2">
                  <label v-for="office in ['MGB']" :key="office" class="flex items-center">
                    <input type="checkbox" :value="office" v-model="form.referredTo" :disabled="!canEditOredFields"
                      class="mr-2 flex-shrink-0" />
                    <span class="text-xs sm:text-sm">{{ office }}</span>
                  </label>
                </div>
              </div>

              <p v-if="validation.referredTo" class="text-red-500 text-xs mt-1">
                {{ validation.referredTo }}
              </p>
            </div>

            <div class="border border-gray-400 p-10" :class="{ 'opacity-200': !canEditOredFields }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RELEASED TO BUREAUS:
                <span v-if="shouldEnableReleaseDateTime" class="text-red-500">*</span>
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker v-model="form.dateTimeReleasedToBureaus" id="dateTimeReleasedToBureaus" class="flex-1"
                  :disabled="!shouldEnableReleaseDateTime || !canEditOredFields" :class="{
                    'cursor-not-allowed': !shouldEnableReleaseDateTime || !canEditOredFields,
                    'border-red-500': validateReleaseDateRequired,
                  }" />
                <input type="time" v-model="form.dateTimeReleasedToBureausTime"
                  :disabled="!shouldEnableReleaseDateTime || !canEditOredFields" :class="{
                    'cursor-not-allowed bg-gray-100':
                      !shouldEnableReleaseDateTime || !canEditOredFields,
                    'border-red-500': validateReleaseDateRequired,
                  }"
                  class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm" />
              </div>
              <div v-if="validateReleaseDateRequired" class="mt-1">
                <p v-if="!form.dateTimeReleasedToBureaus" class="text-red-500 text-xs">
                  Release date is required when referring to MGB/EMB
                </p>
                <p v-if="!form.dateTimeReleasedToBureausTime" class="text-red-500 text-xs">
                  Release time is required when referring to MGB/EMB
                </p>
              </div>
            </div>
          </div>
          <div class="order-3">
            <div class="border border-gray-400 p-3" :class="{
              'border-red-500': validation.redInstructions || validation.redInstructionsTimestamp,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                RED's INSTRUCTIONS: <span v-if="canEditOredFields" class="text-red-500"></span>
              </label>

              <div class="space-y-2 mb-4" :class="{ 'opacity-200 cursor-not-allowed': !canEditOredFields }">
                <label v-for="instruction in redInstructionsList" :key="instruction" class="flex items-start">
                  <input type="checkbox" :value="instruction" v-model="form.redInstructions"
                    :disabled="!canEditOredFields" class="mr-2 mt-0.5 flex-shrink-0" />
                  <span class="text-xs sm:text-sm">{{ instruction }}</span>
                </label>
              </div>

              <textarea v-model="form.redInstructionsTimestamp" placeholder="Input box for RED's instructions"
                :disabled="!canEditOredFields" :class="{
                  'opacity-200 cursor-not-allowed bg-gray-100': !canEditOredFields,
                  'border-red-500': validation.redInstructionsTimestamp,
                }"
                class="w-full border border-gray-400 p-2 text-xs sm:text-sm focus-within:ring-1 focus-within:ring-teal-500 resize-none min-h-[80px]"></textarea>
              <p v-if="validation.redInstructions" class="text-red-500 text-xs mt-1">
                {{ validation.redInstructions }}
              </p>
              <p v-else-if="validation.redInstructionsTimestamp" class="text-red-500 text-xs mt-1">
                {{ validation.redInstructionsTimestamp }}
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3" :class="{
            'opacity-200': isRscigBypass,
            'border-red-500': validation.dateTimeReceivedByOard || validation.timeReceivedByOard,
          }">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY OARD
              <span v-if="isRscigBypass"></span>
            </label>
            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
              <DatePicker v-model="form.dateTimeReceivedByOard" id="dateTimeReceivedByOard" class="flex-1"
                :disabled="areOardRoutingFieldsDisabled" :class="{
                  'opacity-200 cursor-not-allowed': areOardRoutingFieldsDisabled,
                  'border-red-500': validation.dateTimeReceivedByOard,
                }" />
              <input type="time" v-model="form.dateTimeReceivedByOardTime" :disabled="areOardRoutingFieldsDisabled"
                :class="{
                  'opacity-200 cursor-not-allowed bg-gray-100': areOardRoutingFieldsDisabled,
                  'border-red-500': validation.timeReceivedByOard,
                }"
                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm" />
            </div>

            <div class="flex space-x-2 mt-1">
              <div class="flex-1">
                <p v-if="validation.dateTimeReceivedByOard" class="text-red-500 text-xs">
                  {{ validation.dateTimeReceivedByOard }}
                </p>
              </div>
              <div class="flex-1">
                <p v-if="validation.timeReceivedByOard" class="text-red-500 text-xs text-center">
                  {{ validation.timeReceivedByOard }}
                </p>
              </div>
            </div>
          </div>
          <div class="border border-gray-400 p-3" :class="{
            'border-red-500':
              validation.dateTimeReceivedByFinalAction || validation.timeReceivedByFinalAction,
            'border border-gray-400': isRscigBypass && isUserRscig,
          }">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY FINAL ACTION OFFICE:
              <span v-if="isRscigBypass && isUserRscig"> </span>
            </label>
            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
              <DatePicker v-model="form.dateTimeReceivedByFinalAction" id="dateTimeReceivedByFinalAction" class="flex-1"
                :disabled="areFinalActionCompletionFieldsDisabled" :class="{
                  'opacity-200 cursor-not-allowed': areFinalActionCompletionFieldsDisabled,
                  'border-red-500': validation.dateTimeReceivedByFinalAction,
                }" />
              <input type="time" v-model="form.dateTimeReceivedByFinalActionTime"
                :disabled="areFinalActionCompletionFieldsDisabled" :class="{
                  'opacity-200 cursor-not-allowed bg-gray-100':
                    areFinalActionCompletionFieldsDisabled,
                  'border-red-500': validation.timeReceivedByFinalAction /* <-- Apply red border */,
                }"
                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm" />
            </div>

            <div class="flex space-x-2 mt-1">
              <div class="flex-1">
                <p v-if="validation.dateTimeReceivedByFinalAction" class="text-red-500 text-xs">
                  {{ validation.dateTimeReceivedByFinalAction }}
                </p>
              </div>
              <div class="flex-1">
                <p v-if="validation.timeReceivedByFinalAction" class="text-red-500 text-xs text-center">
                  {{ validation.timeReceivedByFinalAction }}
                </p>
              </div>
            </div>

            <input type="checkbox" v-model="form.noComplianceRequired"
              :disabled="isNoComplianceDisabled || areFinalActionCompletionFieldsDisabled"
              value="No Compliance Required" class="mt-3 flex-1 flex-shrink-0" :class="{
                'opacity-200 cursor-not-allowed':
                  isNoComplianceDisabled || areFinalActionCompletionFieldsDisabled,
              }" />
            <label class="text-xs sm:text-sm font-medium text-gray-700" :class="{
              'opacity-200': isNoComplianceDisabled || areFinalActionCompletionFieldsDisabled,
            }">
              No Compliance Required:
            </label>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3" :class="{
            'opacity-200': isRscigBypass,
            'border-red-500': validation.finalActionOffice,
          }">
            <div class="p-2 sm:p-4">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-3">
                FINAL ACTION OFFICE:
                <span v-if="isRscigBypass"></span>
              </label>
              <div class="grid grid-cols-2 gap-x-6" :class="{
                'opacity-200 cursor-not-allowed': isFinalActionOfficeDisabled || isUserOred,
              }">
                <div class="space-y-2">
                  <div v-for="office in ARD_MS_FINAL_ACTION_GROUP" :key="office">
                    <label class="flex items-start">
                      <input type="checkbox" :value="office" v-model="form.finalActionOffice" :disabled="isFinalActionOfficeDisabled || !allowedFinalActionOffices.includes(office)
                        " :class="{ 'opacity-200': !allowedFinalActionOffices.includes(office) }"
                        class="mr-2 mt-0.5 flex-shrink-0" />

                      <span class="text-xs" :class="{ 'text-gray-400': !allowedFinalActionOffices.includes(office) }">
                        {{ office }}
                      </span>
                    </label>
                  </div>
                </div>

                <div class="space-y-2">
                  <div v-for="office in ARD_TS_FINAL_ACTION_GROUP" :key="office">
                    <label class="flex items-start">
                      <input type="checkbox" :value="office" v-model="form.finalActionOffice" :disabled="isFinalActionOfficeDisabled || !allowedFinalActionOffices.includes(office)
                        " :class="{ 'opacity-200': !allowedFinalActionOffices.includes(office) }"
                        class="mr-2 mt-0.5 flex-shrink-0" />

                      <span class="text-xs" :class="{ 'text-gray-400': !allowedFinalActionOffices.includes(office) }">
                        {{ office }}
                      </span>
                    </label>
                  </div>
                </div>
              </div>

              <p v-if="validation.finalActionOffice" class="text-red-500 text-xs mt-3 ml-0 sm:ml-0">
                {{ validation.finalActionOffice }}
              </p>
            </div>
          </div>

          <div class="space-y-3">
            <div class="border border-gray-400 p-3 min-h-[160px]" :class="{
              'border-red-500':
                validation.instructionsForFinalAction /* ADDED: Border for textarea validation */,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                INSTRUCTIONS FOR FINAL ACTION OFFICE:
                <span v-if="isRscigBypass && isUserRscig"></span>
              </label>
              <textarea v-model="form.instructionsForFinalAction" :disabled="areFinalActionCompletionFieldsDisabled"
                :class="{
                  'opacity-200 cursor-not-allowed bg-gray-100':
                    areFinalActionCompletionFieldsDisabled,
                  'border-red-500': validation.instructionsForFinalAction,
                }" class="w-full h-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm" rows="5"></textarea>
              <p v-if="validation.instructionsForFinalAction" class="text-red-500 text-xs mt-1">
                {{ validation.instructionsForFinalAction }}
              </p>
            </div>
            <div class="border border-gray-400 p-3">
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2 text-xs" :class="{
                'opacity-200':
                  isInstructionTypeDisabled || areFinalActionCompletionFieldsDisabled,
              }">
                <label v-for="type in [
                  'Simple',
                  'Complex',
                  'Highly Technical',
                  'Hotline',
                  'Legal Concern',
                ]" :key="type" class="flex items-center" :class="{
                  'cursor-not-allowed':
                    isInstructionTypeDisabled || areFinalActionCompletionFieldsDisabled,
                }">
                  <input type="radio" name="instructionType" :value="type" v-model="form.instructionType"
                    :disabled="isInstructionTypeDisabled || areFinalActionCompletionFieldsDisabled"
                    class="mr-1 accent-red-500 flex-shrink-0" @dblclick="
                      ($event) => {
                        if (form.instructionType === type) {
                          form.instructionType = '' // Clear the selection
                          $event.preventDefault() // Prevent default radio behavior
                        }
                      }
                    " />
                  <span class="truncate">{{ type }}</span>
                </label>
              </div>

              <p v-if="validation.instructionType" class="text-red-500 text-xs mt-1">
                {{ validation.instructionType }}
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="space-y-4">
            <div class="border border-gray-400 p-3 min-h-[120px]" :class="{
              'border-red-500': validation.ardInstructions,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">ARD's INSTRUCTIONS:</label>
              <textarea v-model="form.ardInstructions" :disabled="areOardRoutingFieldsDisabled" :class="{
                'opacity-200 cursor-not-allowed bg-gray-100': areOardRoutingFieldsDisabled,
                'border-red-500': validation.ardInstructions, // Added red border on error
              }" class="w-full h-full p-1 resize-none text-xs sm:text-sm" rows="5"></textarea>

              <p v-if="validation.ardInstructions" class="text-red-500 text-xs mt-1">
                {{ validation.ardInstructions }}
              </p>
            </div>

            <div class="border border-gray-400 p-[18px]">
              <div class="block text-xs sm:text-sm font-medium text-black-700 mb-2">
                ROUTE OF DOCUMENT FOR APPROVAL:
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditOardApprovalSection }">
                <div class="col-span-4 text-sm">DATE & TIME RECEIVED BY OARD:</div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker v-model="form.dateTimeReceivedByOardApproval" :disabled="!canEditOardApprovalSection"
                      class="w-full h-full outline-none bg-transparent" :class="{
                        'border border-red-500 h-[46px] rounded-[8px]':
                          validation.dateTimeReceivedByOardApproval,
                        'border-gray-300': !validation.dateTimeReceivedByOardApproval,
                      }" />
                    <p v-if="validation.dateTimeReceivedByOardApproval" class="text-red-500 text-xs mt-1">
                      {{ validation.dateTimeReceivedByOardApproval }}
                    </p>
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input type="time" v-model="form.timeReceivedByOardApproval" :disabled="!canEditOardApprovalSection"
                      :class="{
                        'border-red-500': validation.timeReceivedByOardApproval,
                        'cursor-not-allowed': !canEditOardApprovalSection,
                      }"
                      class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm" />
                    <p v-if="validation.timeReceivedByOardApproval" class="text-red-500 text-xs mt-1">
                      {{ validation.timeReceivedByOardApproval }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditOardApprovalSection }">
                <div class="col-span-4 text-sm italic pl-4 mt-3">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8 mt-1">
                    <DatePicker v-model="form.oardDateReturnedForRevision" :disabled="!canEditOardApprovalSection"
                      :class="{
                        'border-red-500': validation.oardDateReturnedForRevision,
                      }" class="w-full h-full border-0 outline-none bg-transparent" />
                    <p v-if="validation.oardDateReturnedForRevision" class="text-red-500 text-xs mt-1">
                      {{ validation.oardDateReturnedForRevision }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditOardApprovalSection }">
                <div class="col-span-4 text-sm italic pl-4 mt-4">
                  DATE RECEIVED BY OARD AFTER REVISION
                </div>
                <div class="col-span-8 mt-3">
                  <div class="h-8">
                    <DatePicker v-model="form.dateReceivedByOardAfterRevision" :disabled="!canEditOardApprovalSection"
                      :class="{
                        'border-red-500': validation.dateReceivedByOardAfterRevision,
                      }" class="w-full h-full border-0 outline-none bg-transparent" />
                    <p v-if="validation.dateReceivedByOardAfterRevision" class="text-red-500 text-xs mt-2">
                      {{ validation.dateReceivedByOardAfterRevision }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditOredApprovalSection }">
                <div class="col-span-4 text-sm mt-2">DATE & TIME RECEIVED BY ORED:</div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker v-model="form.dateTimeReceivedByOred" :disabled="!canEditOredApprovalSection" :class="{
                      'border border-red-500 h-[46px] rounded-[8px]':
                        validation.dateTimeReceivedByOred,
                      'border-gray-300': !validation.dateTimeReceivedByOred,
                    }" class="w-full h-full border-0 outline-none bg-transparent" />
                    <p v-if="validation.dateTimeReceivedByOred" class="text-red-500 text-xs mt-1">
                      {{ validation.dateTimeReceivedByOred }}
                    </p>
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input type="time" v-model="form.timeReceivedByOred" :disabled="!canEditOredApprovalSection" :class="{
                      'border-red-500': validation.timeReceivedByOred,
                      'cursor-not-allowed': !canEditOredApprovalSection,
                    }"
                      class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm" />
                    <p v-if="validation.timeReceivedByOred" class="text-red-500 text-xs mt-1">
                      {{ validation.timeReceivedByOred }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditOredApprovalSection }">
                <div class="col-span-4 text-sm italic pl-4 mt-3">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <div class="h-8 mt-1">
                    <DatePicker v-model="form.oredDateReturnedForRevision" :disabled="!canEditOredApprovalSection"
                      :class="{
                        // 🛑 ADDED: Red border for revision return date validation error
                        'border border-red-500 h-[46px] rounded-[8px]':
                          validation.oredDateReturnedForRevision,
                        'border-gray-300': !validation.oredDateReturnedForRevision,
                      }" class="w-full h-full border-0 outline-none bg-transparent" />
                    <p v-if="validation.oredDateReturnedForRevision" class="text-red-500 text-xs mt-1">
                      {{ validation.oredDateReturnedForRevision }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditOredApprovalSection }">
                <div class="col-span-4 text-sm italic pl-4 mt-5">
                  DATE RECEIVED BY ORED AFTER REVISION
                </div>
                <div class="col-span-8 mt-3">
                  <div class="h-8">
                    <DatePicker v-model="form.dateReceivedByOredAfterRevision" :disabled="!canEditOredApprovalSection"
                      :class="{
                        // 🛑 ADDED: Red border for receipt after revision date validation error
                        'border border-red-500 h-[46px] rounded-[8px]':
                          validation.dateReceivedByOredAfterRevision,
                        'border-gray-300': !validation.dateReceivedByOredAfterRevision,
                      }" class="w-full h-full border-0 outline-none bg-transparent" />
                    <p v-if="validation.dateReceivedByOredAfterRevision" class="text-red-500 text-xs mt-2">
                      {{ validation.dateReceivedByOredAfterRevision }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2"
                :class="{ 'opacity-200 cursor-not-allowed': !canEditFinalReleaseField }">
                <div class="col-span-4 text-sm mt-3">
                  DATE & TIME RELEASED TO ACTION OFFICE (APPROVED):
                </div>
                <div class="col-span-4">
                  <div class="h-8">
                    <DatePicker v-model="form.dateTimeReleasedToActionOffice" :disabled="!canEditFinalReleaseField"
                      :class="{
                        // 🛑 ADDED: Red border for final release date validation error
                        'border border-red-500 h-[46px] rounded-[8px]':
                          validation.dateTimeReleasedToActionOffice,
                        'border-gray-300': !validation.dateTimeReleasedToActionOffice,
                      }" class="w-full h-full border-0 outline-none bg-transparent" />
                    <p v-if="validation.dateTimeReleasedToActionOffice" class="text-red-500 text-xs mt-1">
                      {{ validation.dateTimeReleasedToActionOffice }}
                    </p>
                  </div>
                </div>
                <div class="col-span-4">
                  <div class="h-6 items-center justify-center">
                    <input type="time" v-model="form.timeReleasedToActionOffice" :disabled="!canEditFinalReleaseField"
                      :class="{
                        'border-red-500': validation.timeReleasedToActionOffice,
                        'cursor-not-allowed': !canEditFinalReleaseField,
                      }"
                      class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm" />
                    <p v-if="validation.timeReleasedToActionOffice" class="text-red-500 text-xs mt-1">
                      {{ validation.timeReleasedToActionOffice }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="space-y-5">
            <div class="border border-gray-400 p-3">
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">DATE AND TIME DOCUMENT RE-ROUTED TO:</label>
                <div class="flex space-x-4">
                  <DatePicker v-model="form.dateTimeDocumentRerouted" id="dateTimeDocumentRerouted"
                    class="flex-1 rounded" :disabled="areFinalActionCompletionFieldsDisabled" :class="{
                      'opacity-200 cursor-not-allowed': areFinalActionCompletionFieldsDisabled,
                      'border-red-500 border  h-[45px]': validation.dateTimeDocumentRerouted,
                      border: validation.dateTimeDocumentRerouted,
                    }" />
                  <input type="time" v-model="form.dateTimeDocumentReroutedTime"
                    :disabled="areFinalActionCompletionFieldsDisabled" :class="{
                      'opacity-200 cursor-not-allowed bg-gray-100':
                        areFinalActionCompletionFieldsDisabled,
                      'border-red-500': validation.dateTimeDocumentReroutedTime,
                    }"
                    class="flex-1 border border-gray-400 h-[41px] rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-sm mb-3 h-9" />
                </div>
                <div class="flex space-x-4">
                  <p v-if="validation.dateTimeDocumentRerouted" class="text-red-500 text-xs flex-1">
                    {{ validation.dateTimeDocumentRerouted }}
                  </p>
                  <p v-if="validation.dateTimeDocumentReroutedTime" class="text-red-500 text-xs flex-1">
                    {{ validation.dateTimeDocumentReroutedTime }}
                  </p>
                </div>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" :class="{
                'opacity-200 cursor-not-allowed': areFinalActionCompletionFieldsDisabled,
              }">
                <div v-for="office in reRoutedOffices" :key="office" class="space-y-2">
                  <label class="flex items-start">
                    <input type="checkbox" :value="office" v-model="form.reRoutedTo"
                      :disabled="areFinalActionCompletionFieldsDisabled" class="mr-2 mt-0.5 flex-shrink-0" />
                    <span class="text-xs sm:text-sm">{{ office }}</span>
                  </label>
                </div>
              </div>
            </div>
            <div class="border border-gray-400 p-3" :class="{
              'border-red-500':
                validation.dateTimeReceivedByReroutedOffice ||
                validation.dateTimeReceivedByReroutedOfficeTime,
            }">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY RE-ROUTED OFFICE:
                <span v-if="isCurrentUserAReroutedRecipient && isMyRerouteReceiptPending" class="text-red-500">*</span>
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2"
                :class="{ 'opacity-200 cursor-not-allowed': areReroutedReceiptFieldsDisabled }">
                <div class="flex-1">
                  <DatePicker v-model="form.dateTimeReceivedByReroutedOffice"
                    :disabled="areReroutedReceiptFieldsDisabled" placeholder="Select Date" class="flex-1" />

                  <p v-if="validation.dateTimeReceivedByReroutedOffice" class="text-red-500 text-xs mt-1">
                    {{ validation.dateTimeReceivedByReroutedOffice }}
                  </p>
                </div>

                <div class="flex-1">
                  <input v-model="form.dateTimeReceivedByReroutedOfficeTime" type="time"
                    :disabled="areReroutedReceiptFieldsDisabled"
                    class="flex-1 border border-gray-400 h-[41px] w-full rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm" />

                  <p v-if="validation.dateTimeReceivedByReroutedOfficeTime" class="text-red-500 text-xs mt-1">
                    {{ validation.dateTimeReceivedByReroutedOfficeTime }}
                  </p>
                </div>
              </div>
            </div>
            <div class="border border-gray-400 p-3" :class="{
              'opacity-200 cursor-not-allowed': !canAccessUploadSection,
              'border-red-500': validation.uploadFinalActionDocument ||
                validation.uploadDateReleased ||
                validation.uploadModeOfRelease
            }">
              <div class="space-y-3">
                <label class="block text-xs sm:text-sm font-medium text-gray-700">
                  UPLOADING OF FINAL ACTION:
                </label>

                <div :class="{ 'opacity-200 cursor-not-allowed': !canAccessUploadSection }">
                  <div>
                    <label for="finalActionDocument"
                      class="bg-gray-400 text-white px-3 py-2 rounded text-xs w-full sm:w-auto" :class="{
                        'cursor-pointer': canAccessUploadSection && canUploadFinalAction,
                        'cursor-not-allowed': !canAccessUploadSection || !canUploadFinalAction,
                        'bg-red-400': validation.uploadFinalActionDocument
                      }">
                      Upload File
                    </label>
                    <input type="file" id="finalActionDocument" @change="handleFinalActionFileUpload"
                      :disabled="!canAccessUploadSection || !canUploadFinalAction" class="hidden"
                      accept=".pdf,.doc,.docx" />
                    <span class="text-xs text-gray-500 truncate ml-2">
                      {{ form.uploadingFinalAction.finalActionDocumentName || 'No file selected' }}
                    </span>
                  </div>
                  <p v-if="validation.uploadFinalActionDocument" class="text-red-500 text-xs mt-1">
                    {{ validation.uploadFinalActionDocument }}
                  </p>
                </div>
                <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2 sm:items-center">
                  <label for="dateReleased" class="text-xs sm:text-sm font-medium">
                    DATE RELEASED:
                    <span v-if="canUploadFinalAction" class="text-red-500">*</span>
                  </label>
                  <div class="flex-1">
                    <DatePicker v-model="form.uploadingFinalAction.dateReleased" id="dateReleased"
                      :disabled="!canAccessUploadSection || !canUploadFinalAction" :class="{
                        'border-red-500 border h-[46px] rounded-[8px]': validation.uploadDateReleased
                      }" class="flex-1 sm:w-auto" />
                    <p v-if="validation.uploadDateReleased" class="text-red-500 text-xs mt-1">
                      {{ validation.uploadDateReleased }}
                    </p>
                  </div>
                </div>


                <div>
                  <label class="block text-xs mb-2">
                    MODE:
                    <span v-if="canUploadFinalAction" class="text-red-500">*</span>
                  </label>
                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2"
                    :class="{ 'border-red-500 border rounded p-2': validation.uploadModeOfRelease }">
                    <label v-for="mode in ['Email', 'Hand-Carry', 'Postal Services', 'Courier', 'Fax']" :key="mode"
                      class="flex items-center">
                      <input type="checkbox" :value="mode" v-model="form.uploadingFinalAction.mode"
                        :disabled="!canAccessUploadSection || !canUploadFinalAction" class="mr-2" />
                      <span class="text-xs">{{ mode }}</span>
                    </label>
                  </div>
                  <p v-if="validation.uploadModeOfRelease" class="text-red-500 text-xs mt-1">
                    {{ validation.uploadModeOfRelease }}
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </Dialog>
</template>

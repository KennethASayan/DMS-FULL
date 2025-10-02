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
const isActionOfficeUser = computed(() => ['ARD MS', 'ARD TS'].includes(userDepartment.value.toUpperCase()));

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
    dateTimeReceivedByOredOrHea: ''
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
    dateTimeReceivedByFinalActionTime: '',
    noComplianceRequired: false,
    finalActionOffice: [],
    instructionsForFinalAction: '',
    instructionType: '',
    ardInstructions: '',

    // ✅ Approval (flat fields, matches payload)
    dateTimeReceivedByOardApproval: null,
    timeReceivedByOardApproval: '',
    oardDateReturnedForRevision: null,
    dateReceivedByOardAfterRevision: null,

    dateTimeReceivedByOred: null,
    timeReceivedByOred: '',
    oredDateReturnedForRevision: null,
    dateReceivedByOredAfterRevision: null,

    dateTimeReleasedToActionOffice: null,
    timeReleasedToActionOffice: '',

    // ✅ Rerouted
    dateTimeDocumentRerouted: null,
    dateTimeDocumentReroutedTime: '',
    dateTimeReceivedByReroutedOffice: null,
    dateTimeReceivedByReroutedOfficeTime: '',
    reRoutedTo: [],

    // ✅ Uploading final action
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


// Add validation function before submitForm
const validateForm = () => {
    let isValid = true
    Object.keys(validation).forEach((key) => {
        validation[key as keyof ValidationState] = ''
    })

    // Basic validation for required fields
    const requiredFields: (keyof typeof form)[] = [
        'dateReceived',
        'timeReceived',
        'documentClassification',
        'subject',
        'senderName'
    ]

    requiredFields.forEach((field) => {
        const value = form[field]
        if (!value || (Array.isArray(value) && value.length === 0)) {
            validation[field as keyof ValidationState] = `${field.replace(/([A-Z])/g, ' $1').toLowerCase()} is required`
            isValid = false
        }
    })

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
    return form.artaDeadline || ''
})

// 2. Add a new method to handle the file upload
const handleFinalActionFileUpload = (event) => {
    const file = event.target.files[0]
    if (file) {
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
        }
    },
)

watch(
    () => props.document,
    () => {
        formSubmitted.value = false // reset on new document
    },
)

const handleClose = () => {
    formSubmitted.value = false // ✅ reset state
    emit('close')
}

watch(
    () => props.document,
    (newDoc) => {
        if (!newDoc) return

        // --- MAIN DOCUMENT FIELDS ---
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
        form.redInstructionsTimestamp = newDoc.red_instructions_remarks || ''

        // --- ORED/HEA ---
        form.dateTimeReceivedByOredOrHea = newDoc.date_received_by_ored_or_hea
            ? new Date(newDoc.date_received_by_ored_or_hea)
            : null
        form.timeReceivedByOredOrHea = newDoc.time_received_by_ored_or_hea || ''

        // --- RELEASED TO BUREAUS ---
        form.dateTimeReleasedToBureaus = newDoc.date_released_to_bureaus
            ? new Date(newDoc.date_released_to_bureaus)
            : null
        form.dateTimeReleasedToBureausTime = newDoc.time_released_to_bureaus || ''

        if (newDoc.oard) {
            form.dateTimeReceivedByOard = newDoc.oard.date_received_by_oard
                ? new Date(newDoc.oard.date_received_by_oard)
                : null
            form.dateTimeReceivedByOardTime = newDoc.oard.time_received_by_oard || ''
            form.finalActionOffice = newDoc.oard.final_action_office
                ? toArray(newDoc.oard.final_action_office)
                : []
            form.ardInstructions = newDoc.oard.ard_instructions || ''
        } else {
            form.dateTimeReceivedByOard = null
            form.dateTimeReceivedByOardTime = ''
            form.finalActionOffice = []
            form.ardInstructions = ''
        }
// Determine which office's data to load
const currentUserDept = userDepartment.value.toUpperCase();

// Check if document was rerouted to current user's office
const docReroutedOffices = newDoc.rerouted?.office_rerouted;
const reroutedOffices = toArray(docReroutedOffices).map(office => office.toUpperCase());
const isReroutedToMe = reroutedOffices.includes(currentUserDept);

// Check if user is in the original final action offices
const docFinalActionOffices = newDoc.oard?.final_action_office;
const finalOffices = toArray(docFinalActionOffices).map(office => office.toUpperCase());
const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept);

// 1. Setup history objects
const allHistories = newDoc.final_action_history || [];

// ----------------------------------------------------------------------
// ✅ FIX: Find the current user's LATEST specific history entry (for editing)
const myOfficeHistory = [...allHistories]
    .filter(history => history.office_name?.toUpperCase() === currentUserDept)
    // Sort by created_at DESC (newest first)
    .sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())
    [0]; // Get the newest entry, or undefined if none exist.
// ----------------------------------------------------------------------

// FIX: Find the single LATEST record that contains actual completion data.
const latestValidHistory = [...allHistories]
    .filter(history =>
        // Filter out history entries that are just placeholders (i.e., have no main completion data)
        history.date_received_by_final_action_office ||
        history.instructions_for_final_action ||
        history.document_type
    )
    // Sort by created_at descending to get the newest submission at index [0]
    .sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())
    [0]; // Get the first (newest) valid entry

// 3. Determine which history to use for display/editing
// ... existing code for determining isReroutedToMe, isOriginalFinalActionDesk, myOfficeHistory, and latestValidHistory ...

// 3. Determine which history to use for display/editing
let historyToUse = null;
let isEditor = isReroutedToMe || isOriginalFinalActionDesk;


if (isEditor && myOfficeHistory) {
    // SCENARIO 1: The current user is an authorized editor. Use THEIR LATEST submission for editing.
    historyToUse = myOfficeHistory;

} else if ((isUserOred.value || !isEditor) && latestValidHistory) {
    // ✅ FIX: SCENARIO 2 & 3: If ORED OR a non-editor (viewer).
    // This allows *any* user who isn't explicitly assigned to edit a final action
    // to see the LATEST completed entry for monitoring.
    historyToUse = latestValidHistory;

} else if (isEditor && !myOfficeHistory) {
    // SCENARIO 4: User is authorized but hasn't submitted yet (blank slate for new input).
    // historyToUse remains null, so fields are cleared below.
}

// 4. Load the data based on the determined history entry
if (historyToUse) {
    const finalActionDateTime = historyToUse.date_received_by_final_action_office;
    const finalActionTime = historyToUse.time_received_by_final_action_office;

    if (finalActionDateTime) {
        const dateTime = new Date(finalActionDateTime);
        if (!isNaN(dateTime.getTime())) {
            form.dateTimeReceivedByFinalAction = dateTime;
            form.dateTimeReceivedByFinalActionTime = finalActionTime || dateTime.toTimeString().slice(0, 5);
        }
    } else {
        form.dateTimeReceivedByFinalAction = null;
        form.dateTimeReceivedByFinalActionTime = finalActionTime || null;
    }

    form.noComplianceRequired = historyToUse.no_compliance === true ||
                                historyToUse.no_compliance === 'true' ||
                                historyToUse.no_compliance === 'Yes' ||
                                historyToUse.no_compliance === 1;

    form.instructionsForFinalAction = historyToUse.instructions_for_final_action || '';
    form.instructionType = historyToUse.document_type || '';

} else {
    // SCENARIO 3 & 4: Clears fields (either authorized but new, or completely unauthorized)
    form.dateTimeReceivedByFinalAction = null;
    form.dateTimeReceivedByFinalActionTime = null;
    form.noComplianceRequired = false;
    form.instructionsForFinalAction = '';
    form.instructionType = '';
}

        // 3. Load Rerouted Data (Consolidated logic for the rerouted section)
        if (newDoc.rerouted) {

            // a. Date and Time Document Re-routed (when it left the FA Desk)
            form.dateTimeDocumentRerouted = newDoc.rerouted.date_rerouted
                ? new Date(newDoc.rerouted.date_rerouted)
                : null
            form.dateTimeDocumentReroutedTime = newDoc.rerouted.time_rerouted || ''

            // b. Checkbox selection for re-routed offices
            form.reRoutedTo = newDoc.rerouted.office_rerouted
                ? toArray(newDoc.rerouted.office_rerouted)
                : []

            // c. Date and Time Received By Rerouted Office (when recipient desk got it)
            const reroutedReceivedDateTime = newDoc.rerouted.date_received_by_rerouted_office
            const reroutedReceivedTime = newDoc.rerouted.time_received_by_rerouted_office

            if (reroutedReceivedDateTime) {
                const dateTime = new Date(reroutedReceivedDateTime)
                if (!isNaN(dateTime.getTime())) {
                    form.dateTimeReceivedByReroutedOffice = dateTime
                    form.dateTimeReceivedByReroutedOfficeTime = reroutedReceivedTime || dateTime.toTimeString().slice(0, 5)
                } else {
                    form.dateTimeReceivedByReroutedOffice = new Date(reroutedReceivedDateTime)
                    form.dateTimeReceivedByReroutedOfficeTime = reroutedReceivedTime || ''
                }
            } else {
                form.dateTimeReceivedByReroutedOffice = null
                form.dateTimeReceivedByReroutedOfficeTime = ''
            }
        } else {
            // Reset if no rerouted record exists
            form.dateTimeDocumentRerouted = null
            form.dateTimeDocumentReroutedTime = ''
            form.reRoutedTo = []
            form.dateTimeReceivedByReroutedOffice = null
            form.dateTimeReceivedByReroutedOfficeTime = ''
        }

        // --- END FINAL ACTION AND REROUTED LOGIC (CONSOLIDATED) ---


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
        const ufa = newDoc.uploading_of_final_action

        if (ufa) {
            // ✅ Pass Date object to DatePicker
            form.uploadingFinalAction.dateReleased = ufa.date_released
                ? new Date(ufa.date_released)
                : null

            form.uploadingFinalAction.mode = JSON.parse(ufa.mode_of_release || '[]')
            form.uploadingFinalAction.finalActionDocument = ufa.final_action_document || null
            form.uploadingFinalAction.finalActionDocumentName = ufa.final_action_document
                ? ufa.final_action_document.split('/').pop()
                : ''
        } else {
            // reset empty form if no record exists
            form.uploadingFinalAction.dateReleased = null
            form.uploadingFinalAction.mode = []
            form.uploadingFinalAction.finalActionDocument = null
            form.uploadingFinalAction.finalActionDocumentName = ''
        }
    },
    { immediate: true, deep: true },
)

const formatDate = (date: Date | null): string => {
    if (!date) return ''
    return date.toISOString().split('T')[0]
}

const submitForm = async () => {
    if (!validateForm()) {
        console.error('Form validation failed.')
        return
    }

    isLoading.value = true
    try {
        const getValueOrNull = (value: any) =>
            value === '' || value === null || (Array.isArray(value) && value.length === 0) ? null : value

        const getArrayOrNull = (value: any) => (value && value.length > 0 ? value : null)

        // Safe date formatter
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

        // Build FormData instead of JSON
        const formData = new FormData()

        // Append all normal fields
        const payload: Record<string, any> = {
            document_no: getValueOrNull(form.documentNo),
            receiving_office: getValueOrNull(form.receivingOffice),
            date_received: form.dateReceived ? formatDate(form.dateReceived) : null,
            time_received: getValueOrNull(form.timeReceived),
            document_deadline: form.documentDeadline ? formatDate(form.documentDeadline) : null,
            arta_deadline: form.artaDeadline ? formatDate(form.artaDeadline) : null,
            document_classification: getValueOrNull(form.documentClassification),
            subject: getValueOrNull(form.subject),
            name_of_sender_and_address_or_office: getValueOrNull(form.senderName),
            referred_office: getArrayOrNull(form.referredTo),
            remarks_from_ored_or_hea: getValueOrNull(form.remarksFromOredOrHea),
            red_instructions_type: getArrayOrNull(form.redInstructions),
            red_instructions_remarks: getValueOrNull(form.redInstructionsTimestamp),
            original_document: getValueOrNull(form.originalDocumentPath),

            date_received_by_ored_or_hea: form.dateTimeReceivedByOredOrHea
                ? formatDate(form.dateTimeReceivedByOredOrHea)
                : null,
            time_received_by_ored_or_hea: getValueOrNull(form.timeReceivedByOredOrHea),

            date_released_to_bureaus: form.dateTimeReleasedToBureaus
                ? formatDate(form.dateTimeReleasedToBureaus)
                : null,
            time_released_to_bureaus: getValueOrNull(form.dateTimeReleasedToBureausTime),

            date_received_by_oard: form.dateTimeReceivedByOard
                ? formatDate(form.dateTimeReceivedByOard)
                : null,
            time_received_by_oard: getValueOrNull(form.dateTimeReceivedByOardTime),
            final_action_office: getArrayOrNull(form.finalActionOffice),
            ard_instructions: getValueOrNull(form.ardInstructions),

            date_received_by_final_action_office: form.dateTimeReceivedByFinalAction
                ? formatDate(form.dateTimeReceivedByFinalAction)
                : null,
            time_received_by_final_action_office: getValueOrNull(form.dateTimeReceivedByFinalActionTime),
            no_compliance: form.noComplianceRequired,
            instructions_for_final_action: getValueOrNull(form.instructionsForFinalAction),
            document_type: getValueOrNull(form.instructionType),

            date_rerouted: form.dateTimeDocumentRerouted
                ? formatDate(form.dateTimeDocumentRerouted)
                : null,
            time_rerouted: getValueOrNull(form.dateTimeDocumentReroutedTime),
            office_rerouted: getArrayOrNull(form.reRoutedTo),
            date_received_by_rerouted_office: form.dateTimeReceivedByReroutedOffice
                ? formatDate(form.dateTimeReceivedByReroutedOffice)
                : null,
            time_received_by_rerouted_office: getValueOrNull(form.dateTimeReceivedByReroutedOfficeTime),

            date_received_by_oard_approval: form.dateTimeReceivedByOardApproval
                ? formatDate(form.dateTimeReceivedByOardApproval)
                : null,
            time_received_by_oard_approval: getValueOrNull(form.timeReceivedByOardApproval),
            oard_date_returned_to_action_office_for_revision: form.oardDateReturnedForRevision
                ? formatDate(form.oardDateReturnedForRevision)
                : null,
            date_received_by_oard_after_revision: form.dateReceivedByOardAfterRevision
                ? formatDate(form.dateReceivedByOardAfterRevision)
                : null,

            date_received_by_ored: form.dateTimeReceivedByOred
                ? formatDate(form.dateTimeReceivedByOred)
                : null,
            time_received_by_ored: getValueOrNull(form.timeReceivedByOred),
            ored_date_returned_to_action_office_for_revision: form.oredDateReturnedForRevision
                ? formatDate(form.oredDateReturnedForRevision)
                : null,
            date_received_by_ored_after_revision: form.dateReceivedByOredAfterRevision
                ? formatDate(form.oredDateReturnedForRevision)
                : null,

            date_released_to_action_office: form.dateTimeReleasedToActionOffice
                ? formatDate(form.dateTimeReleasedToActionOffice)
                : null,
            time_released_to_action_office: getValueOrNull(form.timeReleasedToActionOffice),
        }

        // Append payload fields into FormData
        Object.entries(payload).forEach(([key, value]) => {
            if (value !== null && value !== undefined) {
                formData.append(key, Array.isArray(value) ? JSON.stringify(value) : value)
            }
        })

   if (form.uploadingFinalAction) {
    // Format and append date_released
    if (form.uploadingFinalAction.dateReleased) {
        const formattedDate = formatDate(form.uploadingFinalAction.dateReleased)
        formData.append('date_released', formattedDate)
    }

    // Append mode_of_release as JSON string ONLY if there are selected modes
    if (form.uploadingFinalAction.mode && form.uploadingFinalAction.mode.length > 0) {
        formData.append('mode_of_release', JSON.stringify(form.uploadingFinalAction.mode))
    }

    // Append file if it exists
    if (form.uploadingFinalAction.finalActionDocument instanceof File) {
        formData.append('final_action_document', form.uploadingFinalAction.finalActionDocument)
    }

}



        // Laravel requires _method for PUT with files
        formData.append('_method', 'PUT')

        const response = await apiClient.post(
            `/dms/documents/${props.document.incoming_initial_id}`,
            formData,
            { headers: { 'Content-Type': 'multipart/form-data' } },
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
        toast.addToast({
            title: 'Error',
            description: error.response?.data?.message || 'Failed to update document',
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
        // Update the base URL to point to the storage path
        const baseURL = 'http://localhost/DMS10/r10api/public/storage'
        // Remove any leading slashes from the document path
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



/**
 * Checks if the logged-in user's department matches the document's receiving_office.
 */
const isUserOriginalReceiver = computed(() => {
    if (!props.document.receiving_office || !userDepartment.value) return false
    return props.document.receiving_office.toUpperCase() === userDepartment.value.toUpperCase()
})

/**
 * Determines if the Common Fields (senderName, dateReceived, etc.) should be disabled.
 * Disabled if: User is NOT the original receiver.
 */
const areCommonFieldsDisabled = computed(() => {
    // The middleware blocks anyone who is NOT the original receiver from modifying common fields.
    // Therefore, the front-end disables them for all non-owners.
    return !isUserOriginalReceiver.value;
});

// Add this computed property after isUserFinalActionDesk (around line 465)

const isNewlyReceivedByActionDesk = computed(() => {
    // 1. Must be the target of a reroute or the original final action desk
    if (!isUserFinalActionDesk.value) return false;

    const currentUserDept = userDepartment.value.toUpperCase();

    // 2. Get the rerouted offices (if any)
    const docReroutedOffices = props.document.rerouted?.office_rerouted;
    const reroutedOffices = toArray(docReroutedOffices).map(office => office.toUpperCase());

    // 3. Check if user is in the rerouted list
    const isUserInReroutedList = reroutedOffices.includes(currentUserDept);

    // 4. If this user is in the rerouted list, check if THEY specifically have already filled in data
    if (isUserInReroutedList) {
        const histories = props.document.finalActionHistory || [];

        // Check if THIS office has already created a history entry
        const hasMyOfficeEntry = histories.some(history =>
            history.office_name?.toUpperCase() === currentUserDept
        );

        // If MY office has no entry yet, this is a new receipt
        return !hasMyOfficeEntry;
    }

    // 5. If not rerouted, check the original final action office
    const docFinalActionOffices = props.document.oard?.final_action_office;
    const finalOffices = toArray(docFinalActionOffices).map(office => office.toUpperCase());
    const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept);

    if (isOriginalFinalActionDesk) {
        const histories = props.document.finalActionHistory || [];

        // Check if THIS office has already filled in their data
        const hasMyOfficeEntry = histories.some(history =>
            history.office_name?.toUpperCase() === currentUserDept
        );

        return !hasMyOfficeEntry;
    }

    return false;
});
/**
 * Filters the list of allowed Final Action Offices based on the ORED's 'Referred To' selection
 * and the current user's department.
 */
const allowedFinalActionOffices = computed(() => {
    // ORED always sees ALL options, even if they can't select them (for visibility).
    if (isUserOred.value) {
        return finalActionOffices;
    }

    const currentUserDept = userDepartment.value.toUpperCase();
    const referredTo = form.referredTo.map(office => office.toUpperCase());

    let allowedList = new Set<string>();

    const isArdMsAction = currentUserDept === 'ARD MS' && referredTo.includes('ARD MS');
    const isArdTsAction = currentUserDept === 'ARD TS' && referredTo.includes('ARD TS');

    if (isArdMsAction) {
        ARD_MS_FINAL_ACTION_GROUP.forEach(office => allowedList.add(office));
    }

    if (isArdTsAction) {
        ARD_TS_FINAL_ACTION_GROUP.forEach(office => allowedList.add(office));
    }

    return Array.from(allowedList);
});


/**
 * Checks if the logged-in user's department is the currently designated Rerouted Office.
 */
const isUserReroutedDesk = computed(() => {
    const currentUserDept = userDepartment.value.toUpperCase();

    // Check if props.document.rerouted exists and has an office_rerouted property
    const docReroutedOffices = props.document.rerouted?.office_rerouted;

    if (!docReroutedOffices) return false;

    // We must parse the array string if it exists
    const reroutedOffices = toArray(docReroutedOffices).map(office => office.toUpperCase());

    // Returns true if the user's department is included in the list of designated rerouted offices
    return reroutedOffices.includes(currentUserDept);
});


/**
 * Checks if the logged-in user's department is the designated Final Action Office OR the Rerouted Desk.
 */
const isUserFinalActionDesk = computed(() => {
    const currentUserDept = userDepartment.value.toUpperCase();

    // Check if props.document.oard exists and has a final_action_office property
    const docFinalActionOffices = props.document.oard?.final_action_office;

    let isOriginalFinalActionDesk = false;
    if (docFinalActionOffices) {
        const finalOffices = toArray(docFinalActionOffices).map(office => office.toUpperCase());
        isOriginalFinalActionDesk = finalOffices.includes(currentUserDept);
    }

    // Authorization is granted if they were the original Final Action Desk OR if they are the current Rerouted Desk.
    return isOriginalFinalActionDesk || isUserReroutedDesk.value;
});


/**
 * Determines if the Final Action Office selection section should be visually disabled for the current user.
 * This is for the ARD MS/TS step.
 */
const isFinalActionOfficeDisabled = computed(() => {
    const currentUserDept = userDepartment.value.toUpperCase();
    const referredTo = form.referredTo.map(office => office.toUpperCase());

    // ORED is blocked from selecting the Final Action Office (ARD MS/TS job).
    if (isUserOred.value) return true;

    // Check if the user is a designated action desk (ARD MS/TS)
    const isTargetOffice = ['ARD MS', 'ARD TS'].includes(currentUserDept);
    const isReferredToCurrentUser = referredTo.includes(currentUserDept);

    // Disable if it's an action office but the document wasn't referred to them.
    return !isTargetOffice || !isReferredToCurrentUser;
});

/**
 * Determines if the Final Action Completion Fields (date received, instructions, type) should be disabled.
 * This is for the Final Action Desk step.
 */
const areFinalActionCompletionFieldsDisabled = computed(() => {
    // If the user is the specific Final Action Desk (either original or re-routed), enable the fields.
    if (isUserFinalActionDesk.value) {
        return false;
    }
    // Otherwise, block everyone else.
    return true;
});

const areOardRoutingFieldsDisabled = computed(() => {
    const currentUserDept = userDepartment.value.toUpperCase();
    const referredTo = form.referredTo.map(office => office.toUpperCase()); // Get the referred offices

    const isActionOffice = ['ARD MS', 'ARD TS'].includes(currentUserDept);

    // Check 1: Must be an authorized Action Office role.
    if (!isActionOffice) {
        return true; // Disabled if not ARD MS or ARD TS
    }

    // Check 2: Must be explicitly referred to by ORED.
    const isReferredToCurrentUser = referredTo.includes(currentUserDept);

    // Disabled if the role is correct but the document wasn't referred to them.
    return !isReferredToCurrentUser;
});

const canEditOardApprovalSection = computed(() => {
    const currentUserDept = userDepartment.value.toUpperCase();
    return ['ARD MS', 'ARD TS'].includes(currentUserDept);
});

const canEditOredApprovalSection = computed(() => {
    return isUserOred.value;
});

const canEditFinalReleaseField = computed(() => {
    return isUserOred.value;
});


// Add this computed property after other computed properties
const canUploadFinalAction = computed(() => {
    const currentUserDept = userDepartment.value.toUpperCase();

    // Check if document was rerouted
    const docReroutedOffices = props.document.rerouted?.office_rerouted;
    const reroutedOffices = toArray(docReroutedOffices).map(office => office.toUpperCase());
    const isReroutedDesk = reroutedOffices.includes(currentUserDept);

    // If rerouted, all rerouted offices can upload
    if (docReroutedOffices && isReroutedDesk) {
        return true;
    }

    // Check if user is original final action office
    const docFinalActionOffices = props.document.oard?.final_action_office;
    const finalOffices = toArray(docFinalActionOffices).map(office => office.toUpperCase());
    const isOriginalFinalActionDesk = finalOffices.includes(currentUserDept);

    return isOriginalFinalActionDesk;
});


// --- END NEW COMPUTED PROPERTIES ---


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
        title="Edit Document"
        position="bottom"
        :close-on-overlay-click="false"
        @close="handleClose"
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
                        >Save Changes</span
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
                            <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                >Receiving Office:</label
                            >
                            <input
                                type="text"
                                v-model="form.receivingOffice"
                                readonly
                                class="w-full border-b bg-gray-100 cursor-not-allowed outline-none py-1 text-xs sm:text-sm"
                            />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-gray-700">Document No:</label>
                            <input
                                type="text"
                                v-model="form.documentNo"
                                readonly
                                class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed"
                            />
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                >Date Received:</label
                            >
                            <DatePicker
                                v-model="form.dateReceived"
                                id="dateReceived"
                                :disabled="areCommonFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed': areCommonFieldsDisabled }"
                            />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                >Time Received:</label
                            >
                            <input
                                type="time"
                                v-model="form.timeReceived"
                                :disabled="areCommonFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areCommonFieldsDisabled }"
                                class="w-full border h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                            />
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                >Document Deadline:</label
                            >
                            <DatePicker
                                v-model="form.documentDeadline"
                                id="documentDeadline"
                                :disabled="areCommonFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed': areCommonFieldsDisabled }"
                            />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                >ARTA Deadline:</label
                            >
                            <input
                                type="text"
                                :value="artaDeadline"
                                readonly
                                class="w-full border-b border-gray-400 bg-gray-50 outline-none py-1 text-xs sm:text-sm cursor-not-allowed text-center"
                            />
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                >Document Classification:</label
                            >
                            <div
                                class="flex flex-col space-y-2 border border-gray-300 rounded p-2"
                                :class="{ 'opacity-50 cursor-not-allowed': areCommonFieldsDisabled }"
                            >
                                <label class="flex items-center">
                                    <input
                                        type="radio"
                                        name="docClass"
                                        value="confidential"
                                        v-model="form.documentClassification"
                                        :disabled="areCommonFieldsDisabled"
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
                                        :disabled="areCommonFieldsDisabled"
                                        class="mr-2 accent-red-500"
                                    />
                                    <span class="text-xs sm:text-sm">General Circulation</span>
                                </label>
                            </div>
                        </div>
                       <!-- Replace the existing original document section in your template -->
<div>
    <label class="block text-xs sm:text-sm font-medium text-gray-700">ORIGINAL DOCUMENT:</label>
    <div class="flex flex-col space-y-2 border border-gray-300 rounded p-2">
        <div v-if="form.originalDocumentPath"
             @click="openOriginalDocument"
             class="flex items-center space-x-2 cursor-pointer hover:bg-gray-100 p-2 rounded">
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-5 w-5 text-gray-500"
                 viewBox="0 0 20 20"
                 fill="currentColor">
                <path fill-rule="evenodd"
                      d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z"
                      clip-rule="evenodd" />
            </svg>
            <span class="text-sm text-blue-600 hover:underline">
                {{ form.originalDocumentPath.split('/').pop() }}
            </span>
        </div>

        <div v-else class="text-sm text-gray-500 italic p-2">
            No document available
        </div>
    </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-medium text-gray-700"
                                    >Received By:</label
                                >
                                <input
                                    type="text"
                                    :value="document.received_by_name || 'N/A'"
                                    readonly
                                    class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="order-2 lg:order-1">
                        <div class="relative border border-gray-400 p-3 min-h-[180px] sm:min-h-[270px]">
                            <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700"
                                >SUBJECT:</label
                            >
                            <textarea
                                v-model="form.subject"
                                @input="handleSubjectInput"
                                @focus="showSuggestions = true"
                                @blur="handleSuggestionBlur"
                                :disabled="areCommonFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areCommonFieldsDisabled }"
                                class="w-full h-full p-1 focus-within:ring-1 mt-6 sm:mt-7 text-xs sm:text-sm resize-none"
                                rows="10"
                            >
                            </textarea>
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
                        </div>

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
                    <div class="order-1 lg:order-2 flex flex-col space-y-3">
                        <div
                            class="relative border p-3 min-h-[80px] flex-1 border-gray-400"
                            :class="{ 'border-red-500': validation.senderName }"
                        >
                            <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700"
                                >NAME OF SENDER AND ADDRESS/OFFICE:</label
                            >
                            <textarea
                                v-model="form.senderName"
                                :disabled="areCommonFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areCommonFieldsDisabled }"
                                class="w-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm mt-6 sm:mt-7"
                                rows="3"
                            ></textarea>
                            <p v-if="validation.senderName" class="text-red-500 text-xs mt-1">
                                {{ validation.senderName }}
                            </p>
                        </div>
                        <div class="border border-gray-400 p-3">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >DATE AND TIME RECEIVED BY ORED/HEA:</label
                            >
                            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                                <DatePicker
                                    v-model="form.dateTimeReceivedByOredOrHea"
                                    id="dateTimeReceivedByOredOrHea"
                                    class="flex-1"
                                    :disabled="!isUserOred"
                                    :class="{ 'opacity-50 cursor-not-allowed': !isUserOred }"
                                />
                                <input
                                    type="time"
                                    v-model="form.timeReceivedByOredOrHea"
                                    :disabled="!isUserOred"
                                    :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': !isUserOred }"
                                    class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <div class="order-1">
                        <div class="border border-gray-400 p-3 min-h-[270px] sm:min-h-[320px]">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >REMARKS FROM THE ORED/HEA:</label
                            >
                            <textarea
                                v-model="form.remarksFromOredOrHea"
                                :disabled="!isUserOred"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': !isUserOred }"
                                class="w-full h-full p-1 focus-within:ring-1 focus-within:ring-teal-500 resize-none text-xs sm:text-sm"
                                rows="10"
                            ></textarea>
                        </div>
                    </div>
                    <div class="order-2 space-y-3">
                        <div class="border border-gray-400 p-3 min-h-[140px]">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >REFERRED TO:</label
                            >
                            <div class="space-y-2" :class="{ 'opacity-50 cursor-not-allowed': !isUserOred }">
                                <label
                                    v-for="office in ['ARD MS', 'ARD TS', 'MGB', 'EMB']"
                                    :key="office"
                                    class="flex items-center"
                                >
                                    <input
                                        type="checkbox"
                                        :value="office"
                                        v-model="form.referredTo"
                                        :disabled="!isUserOred"
                                        class="mr-2 flex-shrink-0"
                                    />
                                    <span class="text-xs sm:text-sm">{{ office }}</span>
                                </label>
                            </div>
                        </div>
                        <div class="border border-gray-400 p-10">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >DATE AND TIME RELEASED TO BUREAUS:</label
                            >
                            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                                <DatePicker
                                    v-model="form.dateTimeReleasedToBureaus"
                                    id="dateTimeReleasedToBureaus"
                                    class="flex-1"
                                    :disabled="!isUserOred"
                                    :class="{ 'opacity-50 cursor-not-allowed': !isUserOred }"
                                />
                                <input
                                    type="time"
                                    v-model="form.dateTimeReleasedToBureausTime"
                                    :disabled="!isUserOred"
                                    :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': !isUserOred }"
                                    class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                                />
                            </div>
                        </div>
                    </div>
                    <div class="order-3">
                        <div class="border border-gray-400 p-3">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >RED's INSTRUCTIONS:</label
                            >
                            <div class="space-y-2 mb-4" :class="{ 'opacity-50 cursor-not-allowed': !isUserOred }">
                                <label
                                    v-for="instruction in redInstructionsList"
                                    :key="instruction"
                                    class="flex items-start"
                                >
                                    <input
                                        type="checkbox"
                                        :value="instruction"
                                        v-model="form.redInstructions"
                                        :disabled="!isUserOred"
                                        class="mr-2 mt-0.5 flex-shrink-0"
                                    />
                                    <span class="text-xs sm:text-sm">{{ instruction }}</span>
                                </label>
                            </div>
                            <textarea
                                v-model="form.redInstructionsTimestamp"
                                placeholder="Input box for RED's instructions"
                                :disabled="!isUserOred"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': !isUserOred }"
                                class="w-full border border-gray-400 p-2 text-xs sm:text-sm focus-within:ring-1 focus-within:ring-teal-500 resize-none min-h-[80px]"
                            ></textarea>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="border border-gray-400 p-3">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                            >DATE AND TIME RECEIVED BY OARD</label
                        >
                        <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                            <DatePicker
                                v-model="form.dateTimeReceivedByOard"
                                id="dateTimeReceivedByOard"
                                class="flex-1"
                                :disabled="areOardRoutingFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed': areOardRoutingFieldsDisabled }"
                            />
                            <input
                                type="time"
                                v-model="form.dateTimeReceivedByOardTime"
                                :disabled="areOardRoutingFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areOardRoutingFieldsDisabled }"
                                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                            />
                        </div>
                    </div>
                    <div class="border border-gray-400 p-3">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                            >DATE AND TIME RECEIVED BY FINAL ACTION OFFICE:</label
                        >
                        <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                             <DatePicker
                                v-model="form.dateTimeReceivedByFinalAction"
                                id="dateTimeReceivedByFinalAction"
                                class="flex-1"
                                :disabled="areFinalActionCompletionFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed': areFinalActionCompletionFieldsDisabled }"
                            />
                            <input
                                type="time"
                                v-model="form.dateTimeReceivedByFinalActionTime"
                                :disabled="areFinalActionCompletionFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areFinalActionCompletionFieldsDisabled }"
                                class="flex-1 border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-1 text-xs sm:text-sm"
                            />
                        </div>
                        <input
                            type="checkbox"
                            v-model="form.noComplianceRequired"
                            :disabled="isNoComplianceDisabled || areFinalActionCompletionFieldsDisabled"
                            value="No Compliance Required"
                            class="mt-3 flex-1 flex-shrink-0"
                            :class="{ 'opacity-50 cursor-not-allowed': isNoComplianceDisabled || areFinalActionCompletionFieldsDisabled }"
                        />
                        <label
                            class="text-xs sm:text-sm font-medium text-gray-700"
                            :class="{ 'opacity-50': isNoComplianceDisabled || areFinalActionCompletionFieldsDisabled }"
                        >
                            No Compliance Required:
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="border border-gray-400 p-3">
                        <div class="p-2 sm:p-4">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-3"
                                >FINAL ACTION OFFICE:</label
                            >
                            <div
                                class="grid grid-cols-2 gap-x-6"
                                :class="{ 'opacity-50 cursor-not-allowed': isFinalActionOfficeDisabled || isUserOred }"
                            >
                                <div class="space-y-2">
                                    <div v-for="office in ARD_MS_FINAL_ACTION_GROUP" :key="office">
                                        <label class="flex items-start">
                                            <input
                                                type="checkbox"
                                                :value="office"
                                                v-model="form.finalActionOffice"
                                                :disabled="isFinalActionOfficeDisabled || isUserOred || (!isUserOred && !allowedFinalActionOffices.includes(office))"
                                                class="mr-2 mt-0.5 flex-shrink-0"
                                            />
                                            <span class="text-xs">{{ office }}</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div v-for="office in ARD_TS_FINAL_ACTION_GROUP" :key="office">
                                        <label class="flex items-start">
                                            <input
                                                type="checkbox"
                                                :value="office"
                                                v-model="form.finalActionOffice"
                                                :disabled="isFinalActionOfficeDisabled || isUserOred || (!isUserOred && !allowedFinalActionOffices.includes(office))"
                                                class="mr-2 mt-0.5 flex-shrink-0"
                                            />
                                            <span class="text-xs">{{ office }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="border border-gray-400 p-3 min-h-[160px]">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >INSTRUCTIONS FOR FINAL ACTION OFFICE:</label
                            >
                            <textarea
                                v-model="form.instructionsForFinalAction"
                                :disabled="areFinalActionCompletionFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areFinalActionCompletionFieldsDisabled }"
                                class="w-full h-full p-1 focus-within:ring-1 resize-none text-xs sm:text-sm"
                                rows="5"
                            ></textarea>
                        </div>
                        <div class="border border-gray-400 p-3">
                            <div
                                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2 text-xs"
                                :class="{ 'opacity-50': isInstructionTypeDisabled || areFinalActionCompletionFieldsDisabled }"
                            >
                                <label
                                    v-for="type in [
                                        'Simple',
                                        'Complex',
                                        'Highly Technical',
                                        'Hotline',
                                        'Legal Concern',
                                    ]"
                                    :key="type"
                                    class="flex items-center"
                                    :class="{ 'cursor-not-allowed': isInstructionTypeDisabled || areFinalActionCompletionFieldsDisabled }"
                                >
                                    <input
                                        type="radio"
                                        name="instructionType"
                                        :value="type"
                                        v-model="form.instructionType"
                                        :disabled="isInstructionTypeDisabled || areFinalActionCompletionFieldsDisabled"
                                        class="mr-1 accent-red-500 flex-shrink-0"
                                        @dblclick="
                                            ($event) => {
                                                if (form.instructionType === type) {
                                                    form.instructionType = '' // Clear the selection
                                                    $event.preventDefault() // Prevent default radio behavior
                                                }
                                            }
                                        "
                                    />
                                    <span class="truncate">{{ type }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-4">
                        <div class="border border-gray-400 p-3 min-h-[120px]">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >ARD's INSTRUCTIONS:</label
                            >
                            <textarea
                                v-model="form.ardInstructions"
                                :disabled="areOardRoutingFieldsDisabled"
                                :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areOardRoutingFieldsDisabled }"
                                class="w-full h-full p-1 resize-none text-xs sm:text-sm"
                                rows="5"
                            ></textarea>
                        </div>

                        <div class="border border-gray-400 p-[18px]">
                            <div class="block text-xs sm:text-sm font-medium text-black-700 mb-2">
                                ROUTE OF DOCUMENT FOR APPROVAL:
                            </div>

                            <div class="grid grid-cols-12 gap-2 mb-3"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditOardApprovalSection }">
                                <div class="col-span-4 text-sm">DATE & TIME RECEIVED BY OARD:</div>
                                <div class="col-span-4">
                                    <div class="h-8">
                                        <DatePicker
                                            v-model="form.dateTimeReceivedByOardApproval"
                                            :disabled="!canEditOardApprovalSection"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                                <div class="col-span-4">
                                    <div class="h-6 items-center justify-center">
                                        <input
                                            type="time"
                                            v-model="form.timeReceivedByOardApproval"
                                            :disabled="!canEditOardApprovalSection"
                                            class="w-full border border-gray-400 h-[41px] cursor-not-allowed rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-12 gap-2"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditOardApprovalSection }">
                                <div class="col-span-4 text-sm italic pl-4">
                                    DATE RETURNED TO ACTION OFFICE FOR REVISION
                                </div>
                                <div class="col-span-8">
                                    <div class="h-8">
                                       <DatePicker
                                            v-model="form.oardDateReturnedForRevision"
                                            :disabled="!canEditOardApprovalSection"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-12 gap-2 mb-4"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditOardApprovalSection }">
                                <div class="col-span-4 text-sm italic pl-4 mt-2">
                                    DATE RECEIVED BY OARD AFTER REVISION
                                </div>
                                <div class="col-span-8">
                                    <div class="h-8 mt-1">
                                            <DatePicker
                                            v-model="form.dateReceivedByOardAfterRevision"
                                            :disabled="!canEditOardApprovalSection"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-12 gap-2 mb-3"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditOredApprovalSection }">
                                <div class="col-span-4 text-sm">DATE & TIME RECEIVED BY ORED:</div>
                                <div class="col-span-4">
                                    <div class="h-8">
                                        <DatePicker
                                            v-model="form.dateTimeReceivedByOred"
                                            :disabled="!canEditOredApprovalSection"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                                <div class="col-span-4">
                                    <div class="h-6 items-center justify-center">
                                       <input
                                            type="time"
                                            v-model="form.timeReceivedByOred"
                                            :disabled="!canEditOredApprovalSection"
                                            class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-12 gap-2"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditOredApprovalSection }">
                                <div class="col-span-4 text-sm italic pl-4">
                                    DATE RETURNED TO ACTION OFFICE FOR REVISION
                                </div>
                                <div class="col-span-8">
                                    <div class="h-8">
                                        <DatePicker
                                            v-model="form.oredDateReturnedForRevision"
                                            :disabled="!canEditOredApprovalSection"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-12 gap-2 mb-4"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditOredApprovalSection }">
                                <div class="col-span-4 text-sm italic pl-4">
                                    DATE RECEIVED BY ORED AFTER REVISION
                                </div>
                                <div class="col-span-8">
                                    <div class="h-8">
                                        <DatePicker
                                            v-model="form.dateReceivedByOredAfterRevision"
                                            :disabled="!canEditOredApprovalSection"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                            </div>

                           <div class="grid grid-cols-12 gap-2"
                             :class="{ 'opacity-50 cursor-not-allowed': !canEditFinalReleaseField }">
                                <div class="col-span-4 text-sm">
                                    DATE & TIME RELEASED TO ACTION OFFICE (APPROVED):
                                </div>
                                <div class="col-span-4">
                                    <div class="h-8">
                                        <DatePicker
                                            v-model="form.dateTimeReleasedToActionOffice"
                                            :disabled="!canEditFinalReleaseField"
                                            class="w-full h-full border-0 outline-none bg-transparent"
                                        />
                                    </div>
                                </div>
                                <div class="col-span-4">
                                    <div class="h-6 items-center justify-center">
                                           <input
                                            type="time"
                                            v-model="form.timeReleasedToActionOffice"
                                            :disabled="!canEditFinalReleaseField"
                                            class="w-full border border-gray-400 h-[41px] rounded focus:border-gray-600 text-center outline-none px-3 py-2 text-xs sm:text-sm"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-5">
                        <div class="border border-gray-400 p-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700"
                                    >DATE AND TIME DOCUMENT RE-ROUTED TO:</label
                                >
                                <div class="flex space-x-4">
                                    <DatePicker
                                        v-model="form.dateTimeDocumentRerouted"
                                        id="dateTimeDocumentRerouted"
                                        class="flex-1"
                                        :disabled="areFinalActionCompletionFieldsDisabled"
                                        :class="{ 'opacity-50 cursor-not-allowed': areFinalActionCompletionFieldsDisabled }"
                                    />
                                    <input
                                        type="time"
                                        v-model="form.dateTimeDocumentReroutedTime"
                                        :disabled="areFinalActionCompletionFieldsDisabled"
                                        :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areFinalActionCompletionFieldsDisabled }"
                                        class="flex-1 border border-gray-400 h-[41px] rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-sm mb-4 h-9"
                                    />
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"
                                :class="{ 'opacity-50 cursor-not-allowed': areFinalActionCompletionFieldsDisabled }">
                                <div v-for="office in reRoutedOffices" :key="office" class="space-y-2">
                                    <label class="flex items-start">
                                        <input
                                            type="checkbox"
                                            :value="office"
                                            v-model="form.reRoutedTo"
                                            :disabled="areFinalActionCompletionFieldsDisabled"
                                            class="mr-2 mt-0.5 flex-shrink-0"
                                        />
                                        <span class="text-xs sm:text-sm">{{ office }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="border border-gray-400 p-3">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2"
                                >DATE AND TIME RECEIVED BY RE-ROUTED OFFICE:</label
                            >
                            <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                                <DatePicker
                                    v-model="form.dateTimeReceivedByReroutedOffice"
                                    id="dateTimeReceivedByReroutedOffice"
                                    class="flex-1"
                                    :disabled="areFinalActionCompletionFieldsDisabled"
                                    :class="{ 'opacity-50 cursor-not-allowed': areFinalActionCompletionFieldsDisabled }"
                                />
                                <input
                                    type="time"
                                    v-model="form.dateTimeReceivedByReroutedOfficeTime"
                                    :disabled="areFinalActionCompletionFieldsDisabled"
                                    :class="{ 'opacity-50 cursor-not-allowed bg-gray-100': areFinalActionCompletionFieldsDisabled }"
                                    class="flex-1 border border-gray-400 h-[41px] rounded px-3 focus:border-gray-600 text-center outline-none py-1 text-xs sm:text-sm"
                                />
                            </div>
                        </div>
                        <div class="border border-gray-400 p-3">
                            <div class="space-y-3">
                                <label class="block text-xs sm:text-sm font-medium text-gray-700">
            UPLOADING OF FINAL ACTION:
        </label>

        <div :class="{ 'opacity-50 cursor-not-allowed': !canUploadFinalAction }">
            <!-- File Upload -->
            <div>
                <label
                    for="finalActionDocument"
                    class="bg-gray-400 text-white px-3 py-2 rounded text-xs w-full sm:w-auto"
                    :class="{ 'cursor-pointer': canUploadFinalAction, 'cursor-not-allowed': !canUploadFinalAction }"
                >
                    Upload File
                </label>
                <input
                    type="file"
                    id="finalActionDocument"
                    @change="handleFinalActionFileUpload"
                    :disabled="!canUploadFinalAction"
                    class="hidden"
                    accept=".pdf,.doc,.docx"
                />
                <span class="text-xs text-gray-500 truncate ml-2">
                    {{ form.uploadingFinalAction.finalActionDocumentName || 'No file selected' }}
                </span>
                                </div>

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
                    :disabled="!canUploadFinalAction"
                    class="flex-1 sm:w-auto"
                />
                                </div>
                                <div>
                                     <label class="block text-xs mb-2">MODE:</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    <label
                        v-for="mode in ['Email', 'Hand-Carry', 'Postal Services', 'Courier', 'Fax']"
                        :key="mode"
                        class="flex items-center"
                    >
                        <input
                            type="checkbox"
                            :value="mode"
                            v-model="form.uploadingFinalAction.mode"
                            :disabled="!canUploadFinalAction"
                            class="mr-2"
                        />
                        <span class="text-xs">{{ mode }}</span>
                    </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </Dialog>
</template>

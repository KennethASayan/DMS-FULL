import { ref, reactive, computed, watch, type Ref } from 'vue'

// --- Interfaces (Moved from .vue file) ---
export interface OardReceipt {
 office_name: string
 date_received_by_oard: Date | string | null
 time_received_by_oard: string
}

export interface ReroutedReceipt {
 office_name: string
 date_received: Date | string | null
 time_received: string
}

export interface FinalActionReceipt {
 office_name: string | null
 date_received_by_final_action_office: Date | string | null
 time_received_by_final_action_office: string | null
 no_compliance: boolean
 instructions_for_final_action: string | null
 document_type: string | null
}

// 🎯 NEW: Interface for Upload History
export interface UploadingFinalActionHistory {
 office_name: string | null;
 date_released: Date | string | null;
 mode_of_release: string | string[] | null;
 final_action_document: string | null;
 created_at: string; // Used for sorting/latest check
}
// ----------------------------------------

// Interface for the Document Prop (Explicitly defined and Exported)
export interface DocumentPropData {
 incoming_initial_id: string | number | null
 received_by_name: string | null
 receiving_office: string
 document_no: string
 date_received: string | null
 time_received: string
 document_deadline: string | null
 arta_deadline: string
 document_classification: string
 subject: string
 name_of_sender_and_address_or_office: string
 original_document: string
 date_received_by_ored_or_hea: string | null
 time_received_by_ored_or_hea: string
 remarks_from_ored_or_hea: string
 referred_office: string | string[] | null
 date_released_to_bureaus: string | null
 time_released_to_bureaus: string
 red_instructions_type: string | string[] | null
 red_instructions_remarks: string
 oard?: {
ard_instructions: string
final_action_office: string | string[] | null
 }
 oard_receipts?: any[]
 rerouted?: {
date_rerouted: string | null
time_rerouted: string
office_rerouted: string | string[] | null
 }
 rerouted_receipts?: any[]
 final_action_history?: any[]
 document_approval?: {
date_received_by_oard_approval: string | null
time_received_by_oard_approval: string
oard_date_returned_to_action_office_for_revision: string | null
date_received_by_oard_after_revision: string | null
date_received_by_ored: string | null
time_received_by_ored: string
ored_date_returned_to_action_office_for_revision: string | null
date_received_by_ored_after_revision: string | null
date_released_to_action_office: string | null
time_released_to_action_office: string
 }
 uploading_of_final_action?: {
date_released: string | null
mode_of_release: string | string[] | null
final_action_document: string | null
 }
  // 💡 Assumed from the context: The controller returns a full history array
  uploading_of_final_action_history?: any[]
}

// --- Constants (Exported for template use) ---
export const allRedInstructions = [
 'For Dissemination',
 'For Compliance',
 'For Discussion',
 'For Appropriate Action',
 'For Record/File/Reference',
 'For Review/Evaluation/Recommendation',
]

// Constants derived from template structure (for iteration)
export const finalActionOfficeColumns = [
['ADMIN DIVISION', 'LEGAL DIVISION', 'FINANCE DIVISION', 'PMD', 'RSCIG'],
['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'],
]
export const reRoutedOfficeColumns = [
['ADMIN DIVISION', 'LEGAL DIVISION','FINANCE DIVISION', 'LPDD'],
['RSCIG', 'CDD', 'ED'],
['PMD', 'SMD', 'OARDTS-TASK FORCE'],
]
export const documentTypes = [
'Simple',
'Complex',
'Highly Technical',
'Hotline',
'Legal Concern',
]
export const finalActionModeColumns = [
['Email', 'Hand-Carry'],
['Courier', 'Fax'],
['Postal Services'],
]

// --- Helper Functions (Exported for template use) ---

export const formatTime12Hour = (timeString: string | null | undefined): string => {
 if (!timeString) return 'N/A'
 try {
const [hours, minutes] = timeString.split(':').map(Number)
if (isNaN(hours) || isNaN(minutes)) return timeString

const ampm = hours >= 12 ? 'pm' : 'am'
const displayHours = hours % 12 || 12
const displayMinutes = String(minutes).padStart(2, '0')

return `${displayHours}:${displayMinutes} ${ampm}`
 } catch (e) {
return timeString
 }
}

export const toArray = (value: any): string[] => {
 if (Array.isArray(value)) {
return value.filter((item: any) => typeof item === 'string')
 }
 if (typeof value === 'string' && value.length > 0) {
try {
 const parsed = JSON.parse(value)
 if (Array.isArray(parsed)) {
return parsed.filter((item: any) => typeof item === 'string')
 }
} catch (e) {
 return value
.split(',')
.map((item: string) => item.trim())
.filter((item: string) => item.length > 0)
}
 }
 return []
}

export const formatDateToLocale = (date: Date | string | null | undefined): string => {
 if (!date) return 'N/A'
 try {
const d = date instanceof Date ? date : new Date(date)
if (isNaN(d.getTime())) return 'Invalid Date'

return d.toLocaleDateString('en-GB', {
 day: 'numeric',
 month: 'long',
 year: 'numeric',
})
 } catch (e) {
return 'Invalid Date'
 }
}

// --- The Core Composable Hook ---
export function useDocumentViewer(documentRef: Ref<DocumentPropData | null>) {

// The reactive state object
const state = reactive({
receivingOffice: '',
documentNo: '',
dateReceived: null as Date | null,
timeReceived: '',
documentDeadline: null as Date | null,
artaDeadline: '',
documentClassification: '',
subject: '',
senderName: '',
originalDocumentPath: '',
dateTimeReceivedByOredOrHea: null as Date | null,
timeReceivedByOredOrHea: '',
remarksFromOredOrHea: '',
referredTo: [] as string[],
dateTimeReleasedToBureaus: null as Date | null,
dateTimeReleasedToBureausTime: '',
redInstructions: [] as string[],
redInstructionsTimestamp: '',

oardReceiptsHistory: [] as OardReceipt[],
reroutedReceiptsHistory: [] as ReroutedReceipt[],
finalActionReceiptsHistory: [] as FinalActionReceipt[],
        // 🎯 NEW: Uploading History array
        uploadingFinalActionHistory: [] as UploadingFinalActionHistory[],

ardInstructions: '',
finalActionOffice: [] as string[],

dateTimeReceivedByFinalAction: null as Date | null,
dateTimeReceivedByFinalActionTime: null as string | null,
noComplianceRequired: false,
instructionsForFinalAction: '',
instructionType: '',

dateTimeReceivedByOardApproval: null as Date | null,
timeReceivedByOardApproval: '',
oardDateReturnedForRevision: null as Date | null,
dateReceivedByOardAfterRevision: null as Date | null,
dateTimeReceivedByOred: null as Date | null,
timeReceivedByOred: '',
oredDateReturnedForRevision: null as Date | null,
dateReceivedByOredAfterRevision: null as Date | null,
dateTimeReleasedToActionOffice: null as Date | null,
timeReleasedToActionOffice: '',

dateTimeDocumentRerouted: null as Date | null,
dateTimeDocumentReroutedTime: '',
reRoutedTo: [] as string[],

dateTimeReceivedByReroutedOffice: null as Date | null,
dateTimeReceivedByReroutedOfficeTime: '',

uploadingFinalAction: {
dateReleased: null as Date | null,
mode: [] as string[],
finalActionDocument: null as string | null,
finalActionDocumentName: '',
},
selectedFinalActionHistory: null as FinalActionReceipt | null,
selectedOardReceipt: null as OardReceipt | null,
selectedReroutedReceipt: null as ReroutedReceipt | null,
        // 🎯 NEW: Selected Upload History object
        selectedUploadHistory: null as UploadingFinalActionHistory | null,
})

// State to control the visibility of the history lists
const isOardHistoryOpen = ref(false)
const isReroutedHistoryOpen = ref(false)
const isFinalActionHistoryOpen = ref(false)
    // 🎯 NEW: Upload History toggle state
    const isUploadHistoryOpen = ref(false)

// --- Computed Properties ---
const createdDocumentId = computed(() => documentRef.value?.incoming_initial_id)

const artaDeadline = computed(() => {
if (state.documentDeadline) {
return 'Not Applicable'
}
return state.artaDeadline || ''
})

const oardReceiptDisplay = computed(() => {
const displayReceipt = state.selectedOardReceipt || state.oardReceiptsHistory[0]

if (!displayReceipt) {
return {
office: 'OARD',
date: 'No receipt recorded.',
}
}

const office = displayReceipt.office_name || 'OARD'
const date = formatDateToLocale(displayReceipt.date_received_by_oard)
const time = formatTime12Hour(displayReceipt.time_received_by_oard)

return {
office: office,
date: `${date} @ ${time}`,
}
})

const reroutedReceiptDisplay = computed(() => {
let displayReceipt = state.selectedReroutedReceipt

if (!displayReceipt && state.reroutedReceiptsHistory.length > 0) {
const sortedHistory = state.reroutedReceiptsHistory.slice().sort(
(a, b) => new Date(b.date_received || 0).getTime() - new Date(a.date_received || 0).getTime(),
)
displayReceipt = sortedHistory[0]
}

if (!displayReceipt) {
return {
office: 'Rerouted Office',
date: 'No receipt recorded.',
}
}

const office = displayReceipt.office_name || 'REROUTED OFFICE'
const date = formatDateToLocale(displayReceipt.date_received)
const time = formatTime12Hour(displayReceipt.time_received)

return {
office: office,
date: `${date} @ ${time}`,
}
})

const finalActionReceiptDisplay = computed(() => {
if (state.finalActionReceiptsHistory.length === 0) {
return {
office: 'Final Action Office',
date: 'No receipt recorded.',
compliance: false,
}
}

const latestReceipt = state.finalActionReceiptsHistory.slice().sort((a, b) => {
const dateA = a.date_received_by_final_action_office
? new Date(
 `${a.date_received_by_final_action_office} ${a.time_received_by_final_action_office || '00:00'}`,
 ).getTime()
: 0
const dateB = b.date_received_by_final_action_office
? new Date(
 `${b.date_received_by_final_action_office} ${b.time_received_by_final_action_office || '00:00'}`,
 ).getTime()
: 0
return dateB - dateA
})[0]

const office = latestReceipt.office_name || 'Final Action Office'
const date = formatDateToLocale(latestReceipt.date_received_by_final_action_office)
const time = formatTime12Hour(latestReceipt.time_received_by_final_action_office)

return {
office: office,
date: latestReceipt.date_received_by_final_action_office ? `${date} @ ${time}` : 'N/A',
compliance: latestReceipt.no_compliance,
}
})

    // 🎯 NEW COMPUTED: Upload Receipt Display
const uploadReceiptDisplay = computed(() => {
let displayReceipt = state.selectedUploadHistory

if (!displayReceipt && state.uploadingFinalActionHistory.length > 0) {
// Sort to get the latest by date_released
const sortedHistory = state.uploadingFinalActionHistory.slice().sort(
(a, b) => new Date(b.date_released || b.created_at).getTime() - new Date(a.date_released || a.created_at).getTime(),
)
displayReceipt = sortedHistory[0]
}

if (!displayReceipt) {
return {
office: 'Action Office',
date: 'No upload recorded.',
}
}

const office = displayReceipt.office_name || 'Action Office'
const date = formatDateToLocale(displayReceipt.date_released)

return {
office: office,
date: `Released: ${date}`,
}
})

// --- Watcher (Initialization Logic) ---
watch(
documentRef,
(newDoc) => {
if (!newDoc) return

// --- CORE FIELDS LOADING ---
state.receivingOffice = newDoc.receiving_office || ''
state.documentNo = newDoc.document_no || ''
state.dateReceived = newDoc.date_received ? new Date(newDoc.date_received) : null
state.timeReceived = newDoc.time_received || ''
state.documentDeadline = newDoc.document_deadline ? new Date(newDoc.document_deadline) : null
state.artaDeadline = newDoc.arta_deadline || ''
state.documentClassification = newDoc.document_classification || ''
state.subject = newDoc.subject || ''
state.senderName = newDoc.name_of_sender_and_address_or_office || ''
state.referredTo = toArray(newDoc.referred_office)
state.originalDocumentPath = newDoc.original_document || ''
state.remarksFromOredOrHea = newDoc.remarks_from_ored_or_hea || ''
state.redInstructions = toArray(newDoc.red_instructions_type)
state.redInstructionsTimestamp = newDoc.red_instructions_remarks || ''
state.dateTimeReceivedByOredOrHea = newDoc.date_received_by_ored_or_hea
? new Date(newDoc.date_received_by_ored_or_hea)
: null
state.timeReceivedByOredOrHea = newDoc.time_received_by_ored_or_hea || ''
state.dateTimeReleasedToBureaus = newDoc.date_released_to_bureaus
? new Date(newDoc.date_released_to_bureaus)
: null
state.dateTimeReleasedToBureausTime = newDoc.time_released_to_bureaus || ''

// --- OARD DATA ---
if (newDoc.oard) {
if (newDoc.oard_receipts && Array.isArray(newDoc.oard_receipts)) {
state.oardReceiptsHistory = newDoc.oard_receipts
.map((receipt: any) => ({
office_name: receipt.office_name,
date_received_by_oard: receipt.date_received_by_oard,
time_received_by_oard: receipt.time_received_by_oard,
}))
.filter((r: OardReceipt) => r.date_received_by_oard)
} else {
state.oardReceiptsHistory = []
}
state.selectedOardReceipt = state.oardReceiptsHistory[0] || null

state.ardInstructions = newDoc.oard.ard_instructions || ''
state.finalActionOffice = newDoc.oard.final_action_office
? toArray(newDoc.oard.final_action_office)
: []
} else {
state.oardReceiptsHistory = []
state.selectedOardReceipt = null
state.ardInstructions = ''
state.finalActionOffice = []
}

// === REROUTED DATA LOADING (Main route info) ===
if (newDoc.rerouted) {
state.dateTimeDocumentRerouted = newDoc.rerouted.date_rerouted
? new Date(newDoc.rerouted.date_rerouted)
: null
state.dateTimeDocumentReroutedTime = newDoc.rerouted.time_rerouted || ''
state.reRoutedTo = toArray(newDoc.rerouted.office_rerouted)
} else {
state.dateTimeDocumentRerouted = null
state.dateTimeDocumentReroutedTime = ''
state.reRoutedTo = []
}

// --- REROUTED RECEIPTS HISTORY ---
if (newDoc.rerouted_receipts && Array.isArray(newDoc.rerouted_receipts)) {
state.reroutedReceiptsHistory = newDoc.rerouted_receipts
.map((receipt: any) => ({
office_name: receipt.office_name,
date_received: receipt.date_received,
time_received: receipt.time_received,
}))
.filter((r: ReroutedReceipt) => r.date_received)
} else {
state.reroutedReceiptsHistory = []
}
const sortedReroutedHistory = state.reroutedReceiptsHistory.slice().sort(
(a, b) => new Date(b.date_received || 0).getTime() - new Date(a.date_received || 0).getTime(),
)
state.selectedReroutedReceipt = sortedReroutedHistory[0] || null

// --- FINAL ACTION HISTORY ---
const allHistories = newDoc.final_action_history || []

if (Array.isArray(allHistories)) {
state.finalActionReceiptsHistory = allHistories
.map((history: any) => ({
office_name: history.office_name,
date_received_by_final_action_office: history.date_received_by_final_action_office,
time_received_by_final_action_office: history.time_received_by_final_action_office,
no_compliance:
history.no_compliance === true ||
history.no_compliance === 'true' ||
history.no_compliance === 'Yes' ||
history.no_compliance === 1,
instructions_for_final_action: history.instructions_for_final_action || null,
document_type: history.document_type || null,
}))
.filter(
(h: FinalActionReceipt) => h.date_received_by_final_action_office || h.no_compliance,
)
} else {
state.finalActionReceiptsHistory = []
}

const sortedHistory = state.finalActionReceiptsHistory.slice().sort((a, b) => {
const dateA = a.date_received_by_final_action_office
? new Date(
 `${a.date_received_by_final_action_office} ${a.time_received_by_final_action_office || '00:00'}`,
 ).getTime()
: 0
const dateB = b.date_received_by_final_action_office
? new Date(
 `${b.date_received_by_final_action_office} ${b.time_received_by_final_action_office || '00:00'}`,
 ).getTime()
: 0
return dateB - dateA
})

const latestValidHistory = sortedHistory[0]

state.selectedFinalActionHistory = latestValidHistory || null

if (latestValidHistory) {
state.dateTimeReceivedByFinalAction = latestValidHistory.date_received_by_final_action_office
? new Date(latestValidHistory.date_received_by_final_action_office)
: null
state.dateTimeReceivedByFinalActionTime =
latestValidHistory.time_received_by_final_action_office || null
state.noComplianceRequired = latestValidHistory.no_compliance
state.instructionsForFinalAction = latestValidHistory.instructions_for_final_action || ''
state.instructionType = latestValidHistory.document_type || ''
} else {
state.dateTimeReceivedByFinalAction = null
state.dateTimeReceivedByFinalActionTime = null
state.noComplianceRequired = false
state.instructionsForFinalAction = ''
state.instructionType = ''
}

// --- document_approval loading logic ---
const docApproval = newDoc.document_approval
if (docApproval) {
state.dateTimeReceivedByOardApproval = docApproval.date_received_by_oard_approval
? new Date(docApproval.date_received_by_oard_approval)
: null
state.timeReceivedByOardApproval = docApproval.time_received_by_oard_approval || ''
state.oardDateReturnedForRevision = docApproval.oard_date_returned_to_action_office_for_revision
? new Date(docApproval.oard_date_returned_to_action_office_for_revision)
: null
state.dateReceivedByOardAfterRevision = docApproval.date_received_by_oard_after_revision
? new Date(docApproval.date_received_by_oard_after_revision)
: null
state.dateTimeReceivedByOred = docApproval.date_received_by_ored
? new Date(docApproval.date_received_by_ored)
: null
state.timeReceivedByOred = docApproval.time_received_by_ored || ''
state.oredDateReturnedForRevision = docApproval.ored_date_returned_to_action_office_for_revision
? new Date(docApproval.ored_date_returned_to_action_office_for_revision)
: null
state.dateReceivedByOredAfterRevision = docApproval.date_received_by_ored_after_revision
? new Date(docApproval.date_received_by_ored_after_revision)
: null
state.dateTimeReleasedToActionOffice = docApproval.date_released_to_action_office
? new Date(docApproval.date_released_to_action_office)
: null
state.timeReleasedToActionOffice = docApproval.time_released_to_action_office || ''
} else {
state.dateTimeReceivedByOardApproval = null
state.timeReceivedByOardApproval = ''
state.oardDateReturnedForRevision = null
state.dateReceivedByOardAfterRevision = null
state.dateTimeReceivedByOred = null
state.timeReceivedByOred = ''
state.oredDateReturnedForRevision = null
state.dateReceivedByOredAfterRevision = null
state.dateTimeReleasedToActionOffice = null
state.timeReleasedToActionOffice = ''
}

            // --- UPLOADING OF FINAL ACTION HISTORY (Populate the history array) ---
const ufaHistory = newDoc.uploading_of_final_action_history
if (Array.isArray(ufaHistory)) {
state.uploadingFinalActionHistory = ufaHistory.map((history: any) => ({
office_name: history.office_name,
date_released: history.date_released,
mode_of_release: history.mode_of_release,
final_action_document: history.final_action_document,
created_at: history.created_at,
}))
} else {
state.uploadingFinalActionHistory = []
}

// Set the initial selected upload history to the latest one
const sortedUploadHistory = state.uploadingFinalActionHistory.slice().sort(
(a, b) => new Date(b.date_released || b.created_at).getTime() - new Date(a.date_released || a.created_at).getTime(),
)
state.selectedUploadHistory = sortedUploadHistory[0] || null

            // --- uploading_of_final_action loading logic (Update to use selected/latest history) ---
const ufaSource = state.selectedUploadHistory
if (ufaSource) {
state.uploadingFinalAction.dateReleased = ufaSource.date_released
? new Date(ufaSource.date_released)
: null
state.uploadingFinalAction.mode = toArray(ufaSource.mode_of_release)
state.uploadingFinalAction.finalActionDocument = ufaSource.final_action_document || null
state.uploadingFinalAction.finalActionDocumentName = ufaSource.final_action_document
? ufaSource.final_action_document.split('/').pop() || ''
: ''
} else {
state.uploadingFinalAction.dateReleased = null
state.uploadingFinalAction.mode = []
state.uploadingFinalAction.finalActionDocument = null
state.uploadingFinalAction.finalActionDocumentName = ''
}
},
{ immediate: true, deep: true },
)

// --- Action Handlers (Mutators for the history selection dropdowns) ---

const selectFinalActionHistory = (receipt: FinalActionReceipt) => {
state.selectedFinalActionHistory = receipt
isFinalActionHistoryOpen.value = false
}

const selectOardHistory = (receipt: OardReceipt) => {
state.selectedOardReceipt = receipt
isOardHistoryOpen.value = false
}

const selectReroutedHistory = (receipt: ReroutedReceipt) => {
state.selectedReroutedReceipt = receipt
isReroutedHistoryOpen.value = false
}

    // 🎯 NEW: Select Upload History Handler
    const selectUploadHistory = (history: UploadingFinalActionHistory) => {
state.selectedUploadHistory = history
isUploadHistoryOpen.value = false
        // Update the visible UFA fields in the state object to reflect the selection
state.uploadingFinalAction.dateReleased = history.date_released
? new Date(history.date_released)
: null
state.uploadingFinalAction.mode = toArray(history.mode_of_release)
state.uploadingFinalAction.finalActionDocument = history.final_action_document || null
state.uploadingFinalAction.finalActionDocumentName = history.final_action_document
? history.final_action_document.split('/').pop() || ''
: ''
}


return {
viewForm: state,
createdDocumentId,
artaDeadline,
oardReceiptDisplay,
reroutedReceiptDisplay,
finalActionReceiptDisplay,
        uploadReceiptDisplay,
        isUploadHistoryOpen,
        selectUploadHistory,
isOardHistoryOpen,
isReroutedHistoryOpen,
isFinalActionHistoryOpen,
selectFinalActionHistory,
selectOardHistory,
selectReroutedHistory,
finalActionOfficeColumns,
reRoutedOfficeColumns,
documentTypes,
finalActionModeColumns,
}
}

// src/components/Dashboard/IncomingDocuments/Incomingdocument(foradding)/index.ts

export interface RouteForApproval {
  dateTimeReceivedByOard: Date | null
  timeReceivedByOard: string
  dateTimeReceivedByOred: Date | null
  timeReceivedByOred: string
  dateTimeReleasedToActionOffice: Date | null
  timeReleasedToActionOffice: string
}

export interface UploadingFinalAction {
  dateReleased: Date | null
  mode: string[]
}

export interface FormData {
  receivingOffice: string
  documentNo: string
  dateReceived: Date | null
  timeReceived: string
  documentDeadline: Date | null
  artaDeadline: string
  documentClassification: string
  subject: string
  senderName: string
  dateTimeReceivedByOredOrHea: Date | null // Changed from dateTimeReceivedByOredDate
  timeReceivedByOredOrHea: string // Changed from dateTimeReceivedByOredTime
  remarksFromOredOrHea: string // Changed from remarksFromOredHea
  referredTo: string[]
  dateTimeReleasedToBureaus: Date | null
  dateTimeReleasedToBureausTime: string
  redInstructions: string[]
  redInstructionsTimestamp: string
  dateTimeReceivedByOard: Date | null
  dateTimeReceivedByOardTime: string
  dateTimeReceivedByFinalAction: Date | null
  dateTimeReceivedByFinalActionTime: string
  finalActionOffice: string[]
  instructionsForFinalAction: string
  instructionType: string
  ardInstructions: string
  routeForApproval: RouteForApproval
  dateReturnedToActionOfficeForRevision: Date | null
  dateReceivedByOardAfterRevision: Date | null
  dateReturnedToActionOfficeForRevision2: Date | null
  dateReceivedByOredAfterRevision: Date | null
  dateTimeDocumentRerouted: Date | null
  dateTimeDocumentReroutedTime: string
  dateTimeReceivedByReroutedOffice: Date | null
  dateTimeReceivedByReroutedOfficeTime: string // ADD THIS LINE
  reRoutedTo: string[]
  noComplianceRequired: boolean
  uploadingFinalAction: UploadingFinalAction
}

export interface ValidationState {
  receivingOffice: string
  documentNo: string
  dateReceived: string
  timeReceived: string
  documentClassification: string
  originalDocument: string
  subject: string
  senderName: string
  redInstructions: string
  redInstructionsTimestamp: string
  timeReceivedByOredOrHea: string
  remarksFromOredOrHea: string
  referredTo: string
  finalActionOffice: string
  instructionsForFinalAction: string
  instructionType: string
  dateTimeReceivedByOredOrHea: string
  dateTimeReleasedToBureaus: string
  dateTimeReleasedToBureausTime: string
  dateTimeReceivedByOard: string
  timeReceivedByOard: string
  ardInstructions: string
  dateTimeReceivedByFinalAction: string
  timeReceivedByFinalAction: string
  dateTimeReceivedByReroutedOffice: string
  dateTimeReceivedByReroutedOfficeTime: string
  dateTimeDocumentRerouted: string
  dateTimeDocumentReroutedTime: string
 dateTimeReceivedByOardApproval: string
  timeReceivedByOardApproval:string
  dateReceivedByOardAfterRevision: string
  oardDateReturnedForRevision: string
  dateTimeReceivedByOred: string
  timeReceivedByOred: string
  oredDateReturnedForRevision: string
  dateReceivedByOredAfterRevision: string
  dateTimeReleasedToActionOffice: string
  timeReleasedToActionOffice: string
  uploadFinalActionDocument: string
  uploadDateReleased: string
  uploadModeOfRelease: string
}

export const RED_INSTRUCTIONS_LIST = [
  'For Dissemination',
  'For Compliance',
  'For Discussion',
  'For Appropriate Action',
  'For Record/File/Reference',
  'For Review/Evaluation/Recommendation',
]

export const FINAL_ACTION_OFFICES = [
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

export const RE_ROUTED_OFFICES = [
  'Admin Division',
  'RSCIG',
  'SMD',
  'Finance Division',
  'CDD',
  'OARDTS-Task Force',
  'Legal Division',
  'ED',
  'PMD',
  'LPDD',
]

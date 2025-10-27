// viewdocumentdrawer.vue

<script setup lang="ts">
import { ref, toRefs, computed, type PropType, type Ref } from 'vue' // 💡 Added Ref import
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import Button from '@/components/ui/button/Button.vue'
import DatePicker from '@/components/ui/datepicker/Datepicker.vue'
import apiClient from '@/services/api'
import { PrinterIcon } from '@heroicons/vue/24/outline'
import toast from '@/components/ui/message/toast'

// 💡 IMPORT TYPES AND UTILITIES FROM THE COMPOSABLE MODULE 💡
import {
  useDocumentViewer,
  formatTime12Hour,
  formatDateToLocale,
  allRedInstructions,
  finalActionOfficeColumns,
  reRoutedOfficeColumns,
  documentTypes,
  finalActionModeColumns,
  type OardReceipt,
  type ReroutedReceipt,
  type FinalActionReceipt,
  type DocumentPropData,
  // 🎯 NEW: Import Upload History Type
  type UploadingFinalActionHistory,
} from './useDocumentData'

// --- PROPS & EMITS ---
const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true,
  },
  document: {
    // 💡 FIX: Allow null as a type and set required to false.
    type: Object as PropType<DocumentPropData | null>,
    required: false, // <-- FIX 2: No longer required, can be null
  },
})

const emit = defineEmits(['close'])

// --- 💡 CALL THE COMPOSABLE HOOK 💡 ---
// Ensure the composable is called even if documentRef.value is initially null
const { document: documentRef } = toRefs(props)

// Destructure all values returned by the composable
const {
  viewForm,
  createdDocumentId,
  artaDeadline,
  oardReceiptDisplay,
  reroutedReceiptDisplay,
  finalActionReceiptDisplay,
  isOardHistoryOpen,
  isReroutedHistoryOpen,
  isFinalActionHistoryOpen,
  selectFinalActionHistory,
  selectOardHistory,
  selectReroutedHistory,
  // 🎯 NEW: Destructure Uploading Final Action properties
  uploadReceiptDisplay,
  isUploadHistoryOpen,
  selectUploadHistory,
} = useDocumentViewer(documentRef as Ref<DocumentPropData | null>) // Cast to ensure correct typing

// --- Action Handlers (Service calls and component-specific logic remain here) ---

const handleClose = () => {
  emit('close')
}

const generatePdf = () => {
  if (createdDocumentId.value) {
    const url = `/dms/documents/print/${createdDocumentId.value}`
    // eslint-disable-next-line @typescript-eslint/ban-ts-comment
    // @ts-ignore
    window.open(`${apiClient.defaults.baseURL}${url}`, '_blank')
  } else {
    toast.addToast({
      title: 'Error',
      description: 'No document ID available for printing.',
      type: 'error',
    })
  }
}

const openOriginalDocument = () => {
  if (viewForm.originalDocumentPath) {
    // Assuming 'http://localhost/DMS10/r10api/storage' is the correct base URL for storage
    const baseURL = 'http://localhost/DMS10/r10api/storage'
    const documentPath = viewForm.originalDocumentPath.replace(/^\//, '')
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

// 🎯 NEW: Handler for opening the Final Action Document
const openFinalActionDocument = () => {
  const documentPath = viewForm.uploadingFinalAction.finalActionDocument
  if (documentPath) {
    const baseURL = 'http://localhost/DMS10/r10api/storage'
    const cleanPath = documentPath.replace(/^\//, '')
    const url = `${baseURL}/${cleanPath}`
    window.open(url, '_blank')
  } else {
    toast.addToast({
      title: 'Error',
      description: 'No final action document available for this entry.',
      type: 'error',
    })
  }
}
</script>

<template>
  <Dialog :is-open="isOpen" type="drawer" title="View Document" position="bottom" :close-on-overlay-click="true"
    @close="handleClose" z-index="z-[10000]">
    <template #title-actions>
      <div class="flex items-center space-x-2">
        <Button type="button" variant="ghost" @click="generatePdf"
          class="w-full sm:w-auto sm:order-2 hover:bg-gray-200 text-gray-800 outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
          <PrinterIcon class="w-5 h-5 mr-2" />
          <span>Click Here to Print</span>
        </Button>
      </div>
    </template>

    <div class="p-3 sm:p-4 md:p-6 overflow-y-auto max-h-[85vh] sm:max-h-[82vh] flex-1 bg-white">
      <div class="space-y-4 md:space-y-6">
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
              <p class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 uppercase">
                {{ viewForm.receivingOffice || 'N/A' }}
              </p>
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Document No:</label>
              <p class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50">
                {{ viewForm.documentNo || 'N/A' }}
              </p>
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Date Received:</label>
              <DatePicker :model-value="viewForm.dateReceived" :disabled="true"
                class="pointer-events-none bg-gray-50" />
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Time Received:</label>
              <p class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50">
                {{ formatTime12Hour(viewForm.timeReceived) || 'N/A' }}
              </p>
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Document Deadline:</label>
              <DatePicker :model-value="viewForm.documentDeadline" :disabled="true"
                class="pointer-events-none bg-gray-50" />
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">ARTA Deadline:</label>
              <p class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50">
                {{ artaDeadline || 'N/A' }}
              </p>
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">Document Classification:</label>
              <div
                class="flex flex-col space-y-2 border border-gray-300 rounded p-2 bg-gray-50 text-gray-700 uppercase">
                {{ viewForm.documentClassification || 'N/A' }}
              </div>
            </div>
            <div>
              <label class="block text-xs sm:text-sm font-medium text-gray-700">ORIGINAL DOCUMENT:</label>
              <div class="flex flex-col space-y-2 border border-gray-300 rounded p-2 bg-gray-50">
                <div v-if="viewForm.originalDocumentPath" @click="openOriginalDocument"
                  class="flex items-center space-x-2 cursor-pointer hover:bg-gray-100 p-2 rounded">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" viewBox="0 0 20 20"
                    fill="currentColor">
                    <path fill-rule="evenodd"
                      d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z"
                      clip-rule="evenodd" />
                  </svg>
                  <span class="text-sm text-blue-600 hover:underline">
                    {{ viewForm.originalDocumentPath.split('/').pop() }}
                  </span>
                </div>
                <div v-else class="text-sm text-gray-500 italic p-2">No document available</div>
              </div>
              <div>
                <label class="block text-xs sm:text-sm font-medium text-gray-700">RECEIVED BY:</label>
                <p class="w-full border-b outline-none py-1 text-xs sm:text-sm bg-gray-50 cursor-not-allowed">
                  {{ props.document?.received_by_name || 'N/A' }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="order-2 lg:order-1">
            <div class="relative border border-gray-400 p-3 min-h-[180px] sm:min-h-[270px]">
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">SUBJECT:</label>
              <p class="w-full h-full p-1 mt-6 sm:mt-7 text-xs sm:text-sm resize-none pt-4 overflow-auto uppercase">
                {{ viewForm.subject || 'N/A' }}
              </p>
            </div>
          </div>
          <div class="order-1 lg:order-2 flex flex-col space-y-3">
            <div class="relative border p-3 min-h-[80px] flex-1 border-gray-400">
              <label class="absolute top-2 left-2 text-xs sm:text-sm font-medium text-gray-700">NAME OF SENDER AND
                ADDRESS/OFFICE:</label>
              <p class="w-full p-1 resize-none text-xs sm:text-sm mt-6 sm:mt-7 pt-4 overflow-auto uppercase">
                {{ viewForm.senderName || 'N/A' }}
              </p>
            </div>
            <div class="border border-gray-400 p-3">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY ORED/HEA:
              </label>

              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker :model-value="viewForm.dateTimeReceivedByOredOrHea" :disabled="true"
                  class="flex-1 pointer-events-none bg-gray-50" />
                <p
                  class="flex-1 border border-gray-400 h-[41px] rounded bg-gray-50 text-center outline-none px-3 py-2 text-xs sm:text-sm">
                  {{ formatTime12Hour(viewForm.timeReceivedByOredOrHea) || 'N/A' }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="order-1">
            <div class="border border-gray-400 p-3 min-h-[220px] sm:min-h-[250px]">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                REMARKS FROM THE ORED/HEA:
              </label>

              <p class="w-full h-full p-1 resize-none text-xs sm:text-sm pt-4 overflow-auto">
                {{ viewForm.remarksFromOredOrHea || 'N/A' }}
              </p>
            </div>
          </div>
          <div class="order-2 space-y-3">
            <div class="border border-gray-400 p-3 min-h-[140px]">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                REFERRED TO:
              </label>

              <div class="grid grid-cols-3 gap-x-4 text-xs sm:text-sm">
                <div class="space-y-2">
                  <div v-for="office in ['ARD MS', 'ARD TS']" :key="office" class="flex items-center space-x-1">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.referredTo.includes(office)" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span class="uppercase" :class="{ 'font-bold': viewForm.referredTo.includes(office) }">{{ office
                      }}</span>
                  </div>
                </div>

                <div class="space-y-2">
                  <div v-for="office in ['RSCIG', 'EMB']" :key="office" class="flex items-center space-x-1">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.referredTo.includes(office)" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span class="uppercase" :class="{ 'font-bold': viewForm.referredTo.includes(office) }">{{ office
                      }}</span>
                  </div>
                </div>

                <div class="space-y-2">
                  <div v-for="office in ['MGB']" :key="office" class="flex items-center space-x-1">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.referredTo.includes(office)" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span class="uppercase" :class="{ 'font-bold': viewForm.referredTo.includes(office) }">{{ office
                      }}</span>
                  </div>
                </div>
              </div>
              <div v-if="viewForm.referredTo.length === 0" class="italic text-gray-500 mt-2">
                No offices referred.
              </div>
            </div>

            <div class="border border-gray-400 p-3">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RELEASED TO BUREAUS:
              </label>
              <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2">
                <DatePicker :model-value="viewForm.dateTimeReleasedToBureaus" :disabled="true"
                  class="flex-1 pointer-events-none bg-gray-50" />
                <p
                  class="flex-1 border border-gray-400 h-[41px] rounded bg-gray-50 text-center outline-none px-3 py-2 text-xs sm:text-sm">
                  {{ formatTime12Hour(viewForm.dateTimeReleasedToBureausTime) || 'N/A' }}
                </p>
              </div>
            </div>
          </div>
          <div class="order-3">
            <div class="border border-gray-400 p-3">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                RED's INSTRUCTIONS:
              </label>

              <div class="space-y-2 mb-4">
                <div class="grid grid-cols-2 gap-2 text-xs sm:text-sm">
                  <div v-for="instruction in allRedInstructions" :key="instruction" class="flex items-center space-x-1">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.redInstructions.includes(instruction)" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span :class="{
                      'font-bold': viewForm.redInstructions.includes(instruction),
                      'text-gray-700': !viewForm.redInstructions.includes(instruction),
                    }">{{ instruction }}</span>
                  </div>
                </div>
                <div v-if="viewForm.redInstructions.length === 0" class="italic text-gray-500 mt-2">
                  No instructions selected.
                </div>
              </div>
              <div class="w-full border border-gray-400 p-2 text-xs sm:text-sm resize-none min-h-[80px] bg-gray-50">
                {{ viewForm.redInstructionsTimestamp || 'N/A' }}
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="border border-gray-400 p-3 relative">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY OARD:
            </label>

            <div class="relative">
              <button type="button" @click="isOardHistoryOpen = !isOardHistoryOpen"
                class="w-full bg-gray-100 p-3 rounded shadow-inner text-left flex justify-between items-center border border-gray-300 hover:bg-gray-200 transition"
                :class="{
                  'border-blue-500': isOardHistoryOpen,
                  'cursor-default': viewForm.oardReceiptsHistory.length === 0,
                }" :disabled="viewForm.oardReceiptsHistory.length === 0">
                <div>
                  <p class="text-sm font-bold text-gray-700">
                    {{ oardReceiptDisplay.office }}
                  </p>
                  <p class="text-xs text-gray-700">
                    {{ oardReceiptDisplay.date }}
                  </p>
                </div>
                <svg v-if="viewForm.oardReceiptsHistory.length > 0"
                  class="w-4 h-4 text-gray-600 ml-2 transform transition-transform"
                  :class="{ 'rotate-180': isOardHistoryOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                  xmlns="http://www.w3.org/2000/svg">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
              </button>

              <div v-if="isOardHistoryOpen"
                class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded shadow-lg max-h-48 overflow-y-auto">
                <div v-for="(receipt, index) in viewForm.oardReceiptsHistory" :key="index"
                  @click="selectOardHistory(receipt as OardReceipt)"
                  class="p-3 hover:bg-gray-100 border-b last:border-b-0 cursor-pointer"
                  :class="{ 'bg-gray-200': viewForm.selectedOardReceipt === receipt }">
                  <p class="text-xs font-bold text-gray-700">
                    {{ receipt.office_name || 'OARD' }}
                  </p>
                  <p class="text-xs text-gray-600">
                    {{ formatDateToLocale(receipt.date_received_by_oard) }} @
                    {{ formatTime12Hour(receipt.time_received_by_oard) || 'N/A' }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="border border-gray-400 p-3">
            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
              DATE AND TIME RECEIVED BY FINAL ACTION OFFICE:
            </label>

            <div class="relative">
              <button type="button" @click="isFinalActionHistoryOpen = !isFinalActionHistoryOpen"
                class="w-full bg-gray-100 p-3 rounded shadow-inner text-left flex justify-between items-center border border-gray-300 hover:bg-gray-200 transition"
                :class="{
                  'border-blue-500': isFinalActionHistoryOpen,
                  'cursor-default': viewForm.finalActionReceiptsHistory.length === 0,
                }" :disabled="viewForm.finalActionReceiptsHistory.length === 0">
                <div>
                  <p class="text-sm font-bold text-gray-700">
                    {{
                      viewForm.selectedFinalActionHistory?.office_name ||
                      finalActionReceiptDisplay.office
                    }}
                  </p>
                  <p class="text-xs text-gray-700">
                    {{
                      viewForm.selectedFinalActionHistory
                        ? formatDateToLocale(
                          viewForm.selectedFinalActionHistory
                            .date_received_by_final_action_office,
                        ) +
                        ' @ ' +
                        formatTime12Hour(
                          viewForm.selectedFinalActionHistory
                            .time_received_by_final_action_office,
                        )
                        : finalActionReceiptDisplay.date
                    }}
                  </p>
                </div>
                <svg v-if="viewForm.finalActionReceiptsHistory.length > 0"
                  class="w-4 h-4 text-gray-600 ml-2 transform transition-transform"
                  :class="{ 'rotate-180': isFinalActionHistoryOpen }" fill="none" stroke="currentColor"
                  viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
              </button>

              <div v-if="isFinalActionHistoryOpen"
                class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded shadow-lg max-h-48 overflow-y-auto">
                <div v-for="(receipt, index) in viewForm.finalActionReceiptsHistory" :key="index"
                  @click="selectFinalActionHistory(receipt as FinalActionReceipt)"
                  class="p-3 hover:bg-gray-100 border-b last:border-b-0 cursor-pointer"
                  :class="{ 'bg-gray-200': viewForm.selectedFinalActionHistory === receipt }">
                  <p class="text-xs font-bold text-gray-700">
                    {{ receipt.office_name || 'Final Action Office' }}
                    <span v-if="receipt.no_compliance"
                      class="ml-2 px-1 py-0 bg-red-100 text-red-800 rounded-full font-normal">
                      NO COMPLIANCE
                    </span>
                  </p>
                  <p class="text-xs text-gray-600">
                    {{ formatDateToLocale(receipt.date_received_by_final_action_office) }} @
                    {{ formatTime12Hour(receipt.time_received_by_final_action_office) || 'N/A' }}
                  </p>
                </div>
              </div>
            </div>

            <div class="mt-3">
              <span class="text-xs sm:text-sm font-medium text-gray-700">
                No Compliance Required:
              </span>
              <span class="ml-2 px-2 py-0.5 rounded text-xs" :class="(viewForm.selectedFinalActionHistory?.no_compliance ??
                  viewForm.noComplianceRequired)
                  ? 'bg-red-100 text-red-800'
                  : 'bg-gray-100 text-gray-800'
                ">
                {{
                  (viewForm.selectedFinalActionHistory?.no_compliance ??
                    viewForm.noComplianceRequired)
                    ? 'YES'
                    : 'NO'
                }}
              </span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="border border-gray-400">
            <div class="sm:p-4">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-3">FINAL ACTION OFFICE:</label>
              <div class="grid grid-cols-2 gap-x-6 text-xs sm:text-sm">
                <div class="space-y-2 mt-3">
                  <div v-for="office in finalActionOfficeColumns[0]" :key="office" class="flex items-center space-x-2">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.finalActionOffice.includes(office)" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span class="text-xs uppercase" :class="{
                      'font-bold text-gray-900': viewForm.finalActionOffice.includes(office),
                      'text-gray-700': !viewForm.finalActionOffice.includes(office),
                    }">{{ office }}</span>
                  </div>
                </div>
                <div class="space-y-2 mt-3">
                  <div v-for="office in finalActionOfficeColumns[1]" :key="office" class="flex items-center space-x-2">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.finalActionOffice.includes(office)" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span class="text-xs uppercase" :class="{
                      'font-bold text-gray-900': viewForm.finalActionOffice.includes(office),
                      'text-gray-700': !viewForm.finalActionOffice.includes(office),
                    }">{{ office }}</span>
                  </div>
                </div>
              </div>
              <div v-if="viewForm.finalActionOffice.length === 0" class="italic text-gray-500 mt-2">
                No final action office selected.
              </div>
            </div>
          </div>

          <div class="space-y-3">
            <div class="border border-gray-400 p-3 min-h-[160px]">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                INSTRUCTIONS FOR FINAL ACTION OFFICE:
              </label>
              <p class="w-full h-full p-1 resize-none text-xs sm:text-sm pt-4 overflow-auto">
                {{ viewForm.selectedFinalActionHistory?.instructions_for_final_action || 'N/A' }}
              </p>
            </div>

            <div class="border border-gray-400 p-3">
              <!-- Only show document types if NO COMPLIANCE is NOT selected -->
              <div v-if="!viewForm.selectedFinalActionHistory?.no_compliance"
                class="flex flex-wrap gap-y-2 gap-x-12 sm:gap-x-24 lg:gap-x-12 text-xs sm:text-sm justify-start">
                <div v-for="type in documentTypes" :key="type" class="flex items-center space-x-1">
                  <div class="flex items-center w-4 h-4">
                    <svg v-if="viewForm.selectedFinalActionHistory?.document_type === type"
                      xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                      <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd" />
                    </svg>
                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                      viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <circle cx="12" cy="12" r="10" />
                    </svg>
                  </div>
                  <span :class="{
                    'font-bold text-gray-900':
                      viewForm.selectedFinalActionHistory?.document_type === type,
                    'text-gray-700': viewForm.selectedFinalActionHistory?.document_type !== type,
                  }">{{ type }}</span>
                </div>
              </div>
              <!-- Show message when No Compliance is selected -->
              <div v-else class="text-sm text-gray-500 italic p-2">
                No instruction type required (No Compliance)
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="space-y-4">
            <div class="border border-gray-400 p-3 min-h-[200px]">
              <label class="block text-xs sm:text-sm font-medium text-gray-700">ARD's INSTRUCTIONS:</label>
              <p class="w-full h-full resize-none text-xs sm:text-sm pt-4 overflow-auto">
                {{ viewForm.ardInstructions || 'N/A' }}
              </p>
            </div>

            <div class="border border-gray-400 p-[18px]">
              <div class="block text-xs sm:text-sm font-medium text-black-700 mb-2">
                ROUTE OF DOCUMENT FOR APPROVAL:
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3 items-center">
                <div class="col-span-4 text-xs sm:text-sm">DATE & TIME RECEIVED BY OARD:</div>
                <div class="col-span-4">
                  <DatePicker :model-value="viewForm.dateTimeReceivedByOardApproval" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50" />
                </div>
                <div class="col-span-4">
                  <p
                    class="w-full border border-gray-400 h-[41px] rounded bg-gray-50 text-center outline-none px-3 py-2 text-xs sm:text-sm">
                    {{ formatTime12Hour(viewForm.timeReceivedByOardApproval) || 'N/A' }}
                  </p>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 items-center">
                <div class="col-span-4 text-xs sm:text-sm italic pl-4 mt-2">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <DatePicker :model-value="viewForm.oardDateReturnedForRevision" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50" />
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4 items-center">
                <div class="col-span-4 text-xs sm:text-sm italic pl-4 mt-2">
                  DATE RECEIVED BY OARD AFTER REVISION
                </div>
                <div class="col-span-8">
                  <DatePicker :model-value="viewForm.dateReceivedByOardAfterRevision" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50 mt-1" />
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-3 items-center">
                <div class="col-span-4 text-xs sm:text-sm mt-2">DATE & TIME RECEIVED BY ORED:</div>
                <div class="col-span-4">
                  <DatePicker :model-value="viewForm.dateTimeReceivedByOred" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50" />
                </div>
                <div class="col-span-4">
                  <p
                    class="w-full border border-gray-400 h-[41px] rounded bg-gray-50 text-center outline-none px-3 py-2 text-xs sm:text-sm">
                    {{ formatTime12Hour(viewForm.timeReceivedByOred) || 'N/A' }}
                  </p>
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 items-center">
                <div class="col-span-4 text-xs sm:text-sm italic pl-4 mt-2">
                  DATE RETURNED TO ACTION OFFICE FOR REVISION
                </div>
                <div class="col-span-8">
                  <DatePicker :model-value="viewForm.oredDateReturnedForRevision" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50" />
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 mb-4 items-center">
                <div class="col-span-4 text-xs sm:text-sm italic pl-4 mt-2">
                  DATE RECEIVED BY ORED AFTER REVISION
                </div>
                <div class="col-span-8">
                  <DatePicker :model-value="viewForm.dateReceivedByOredAfterRevision" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50 mt-1" />
                </div>
              </div>

              <div class="grid grid-cols-12 gap-2 items-center">
                <div class="col-span-4 text-xs sm:text-sm mt-3">
                  DATE & TIME RELEASED TO ACTION OFFICE (APPROVED):
                </div>
                <div class="col-span-4">
                  <DatePicker :model-value="viewForm.dateTimeReleasedToActionOffice" :disabled="true"
                    class="w-full pointer-events-none bg-gray-50" />
                </div>
                <div class="col-span-4">
                  <p
                    class="w-full border border-gray-400 h-[41px] rounded bg-gray-50 text-center outline-none px-3 py-2 text-xs sm:text-sm">
                    {{ formatTime12Hour(viewForm.timeReleasedToActionOffice) }}
                  </p>
                </div>
              </div>
            </div>
          </div>
          <div class="space-y-5">
            <div class="border border-gray-400 p-3">
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">DATE AND TIME DOCUMENT RE-ROUTED TO:</label>
                <div class="flex space-x-4">
                  <DatePicker :model-value="viewForm.dateTimeDocumentRerouted" :disabled="true"
                    class="flex-1 pointer-events-none bg-gray-50" />
                  <p
                    class="flex-1 border border-gray-400 h-[41px] rounded bg-gray-50 text-center outline-none px-3 py-2 text-xs sm:text-sm">
                    {{ formatTime12Hour(viewForm.dateTimeDocumentReroutedTime) || 'N/A' }}
                  </p>
                </div>
              </div>
              <label class="block text-sm font-medium text-gray-700 mt-4 mb-2">Re-Routed Offices:</label>
              <div class="grid grid-cols-3 gap-x-4 text-xs sm:text-sm">
                <div v-for="(col, colIndex) in reRoutedOfficeColumns" :key="colIndex" class="space-y-2">
                  <div v-for="office in col" :key="office" class="flex items-center space-x-1">
                    <div class="flex items-center w-4 h-4">
                      <svg v-if="viewForm.reRoutedTo.includes(office)" viewBox="0 0 20 20" fill="#10B981"
                        class="h-4 w-4">
                        <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                          clip-rule="evenodd" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                      </svg>
                    </div>
                    <span class="uppercase" :class="{ 'font-bold': viewForm.reRoutedTo.includes(office) }">{{ office
                      }}</span>
                  </div>
                </div>
              </div>
              <span v-if="viewForm.reRoutedTo.length === 0" class="italic text-gray-500 mt-2">N/A</span>
            </div>

            <div class="border border-gray-400 p-3 relative">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                DATE AND TIME RECEIVED BY RE-ROUTED OFFICE:
              </label>

              <div class="relative">
                <button type="button" @click="isReroutedHistoryOpen = !isReroutedHistoryOpen"
                  class="w-full bg-gray-100 p-3 rounded shadow-inner text-left flex justify-between items-center border border-gray-300 hover:bg-gray-200 transition"
                  :class="{
                    'border-blue-500': isReroutedHistoryOpen,
                    'cursor-default': viewForm.reroutedReceiptsHistory.length === 0,
                  }" :disabled="viewForm.reroutedReceiptsHistory.length === 0">
                  <div>
                    <p class="text-sm font-bold text-gray-700">
                      {{
                        viewForm.selectedReroutedReceipt?.office_name ||
                        reroutedReceiptDisplay.office
                      }}
                    </p>
                    <p class="text-xs text-gray-700">
                      {{
                        viewForm.selectedReroutedReceipt
                          ? formatDateToLocale(viewForm.selectedReroutedReceipt.date_received) +
                          ' @ ' +
                          formatTime12Hour(viewForm.selectedReroutedReceipt.time_received)
                          : reroutedReceiptDisplay.date
                      }}
                    </p>
                  </div>
                  <svg v-if="viewForm.reroutedReceiptsHistory.length > 0"
                    class="w-4 h-4 text-gray-600 ml-2 transform transition-transform"
                    :class="{ 'rotate-180': isReroutedHistoryOpen }" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                  </svg>
                </button>

                <div v-if="isReroutedHistoryOpen"
                  class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded shadow-lg max-h-48 overflow-y-auto">
                  <div v-for="(receipt, index) in viewForm.reroutedReceiptsHistory" :key="index"
                    @click="selectReroutedHistory(receipt as ReroutedReceipt)"
                    class="p-3 hover:bg-gray-100 border-b last:border-b-0 cursor-pointer"
                    :class="{ 'bg-gray-200': viewForm.selectedReroutedReceipt === receipt }">
                    <p class="text-xs font-bold text-gray-700">
                      {{ receipt.office_name || 'REROUTED OFFICE' }}
                    </p>
                    <p class="text-xs text-gray-600">
                      {{ formatDateToLocale(receipt.date_received) }} @
                      {{ formatTime12Hour(receipt.time_received) || 'N/A' }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <div class="border border-gray-400 p-3">
              <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                UPLOADING OF FINAL ACTION:
              </label>

              <div class="relative">
                <button type="button" @click="isUploadHistoryOpen = !isUploadHistoryOpen"
                  class="w-full bg-gray-100 p-3 rounded shadow-inner text-left flex justify-between items-center border border-gray-300 hover:bg-gray-200 transition"
                  :class="{
                    'border-blue-500': isUploadHistoryOpen,
                    'cursor-default': viewForm.uploadingFinalActionHistory.length === 0,
                  }" :disabled="viewForm.uploadingFinalActionHistory.length === 0">
                  <div>
                    <p class="text-sm font-bold text-gray-700">
                      {{ uploadReceiptDisplay.office }}
                    </p>
                    <p class="text-xs text-gray-700">
                      {{ uploadReceiptDisplay.date }}
                    </p>
                  </div>
                  <svg v-if="viewForm.uploadingFinalActionHistory.length > 0"
                    class="w-4 h-4 text-gray-600 ml-2 transform transition-transform"
                    :class="{ 'rotate-180': isUploadHistoryOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                  </svg>
                </button>

                <div v-if="isUploadHistoryOpen"
                  class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded shadow-lg max-h-48 overflow-y-auto">
                  <div v-for="(history, index) in viewForm.uploadingFinalActionHistory" :key="index"
                    @click="selectUploadHistory(history as UploadingFinalActionHistory)"
                    class="p-3 hover:bg-gray-100 border-b last:border-b-0 cursor-pointer"
                    :class="{ 'bg-gray-200': viewForm.selectedUploadHistory === history }">
                    <p class="text-xs font-bold text-gray-700">
                      {{ history.office_name || 'Action Office' }}
                    </p>
                    <p class="text-xs text-gray-600">
                      Released: {{ formatDateToLocale(history.date_released) || 'N/A' }}
                    </p>
                  </div>
                </div>
              </div>
              <div class="space-y-3">
                <div v-if="viewForm.uploadingFinalAction.finalActionDocumentName" @click="openFinalActionDocument"
                  class="flex items-center space-x-2 cursor-pointer hover:bg-gray-100 p-2 rounded">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" viewBox="0 0 20 20"
                    fill="currentColor">
                    <path fill-rule="evenodd"
                      d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z"
                      clip-rule="evenodd" />
                  </svg>
                  <span class="text-xs text-blue-600 hover:underline cursor-pointer">
                    {{ viewForm.uploadingFinalAction.finalActionDocumentName }}
                  </span>
                </div>
                <div v-else class="text-xs text-gray-500 italic p-2">
                  No final action file uploaded.
                </div>

                <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-2 sm:items-center">
                  <label for="dateReleased" class="text-xs sm:text-sm font-medium">DATE RELEASED:</label>
                  <DatePicker :model-value="viewForm.uploadingFinalAction.dateReleased" :disabled="true"
                    class="flex-1 sm:w-auto pointer-events-none bg-gray-50" />
                </div>

                <div>
                  <label class="block text-xs mb-2">MODE:</label>
                  <div class="grid grid-cols-3 gap-x-4 text-xs sm:text-sm">
                    <div v-for="(col, colIndex) in finalActionModeColumns" :key="colIndex" class="space-y-2">
                      <div v-for="mode in col" :key="mode" class="flex items-center space-x-1">
                        <div class="flex items-center w-4 h-4">
                          <svg v-if="viewForm.uploadingFinalAction.mode.includes(mode)"
                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#10B981" class="h-4 w-4">
                            <path fill-rule="evenodd"
                              d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                              clip-rule="evenodd" />
                          </svg>
                          <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                          </svg>
                        </div>
                        <span :class="{
                          'font-bold': viewForm.uploadingFinalAction.mode.includes(mode),
                          'text-gray-700': !viewForm.uploadingFinalAction.mode.includes(mode),
                        }">
                          {{ mode }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Dialog>
</template>

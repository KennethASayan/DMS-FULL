<script setup lang="ts">
import { ref, defineProps, defineEmits, watch, computed } from 'vue'
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import { Users } from '@/data/users'
import apiClient from '@/services/api' 
import { Timeline as ATimeline, Tag as ATag, Card as ACard } from 'ant-design-vue'
import { CheckCircleOutlined, ClockCircleOutlined, UserOutlined } from '@ant-design/icons-vue'

const props = defineProps({
  isOpen: Boolean,
  documentId: [String, Number, null],
  documentNo: [String, null],
  documentType: String,
    description: {
        type: String,
        default: ''
    }
})

const emit = defineEmits(['close'])

interface TimelineItem {
  timestamp: string;
  office: string;
  processedBy: string;
  description: string;
  status: 'complete' | 'process' | 'wait' | 'error';
  compliance: string | null;
  referral: string;
  date: string; 
}

const timelineData = ref<TimelineItem[]>([])
const isLoading = ref(false)
const fetchError = ref<string | null>(null)

/**
 * Computed property for the Dialog's dynamic title.
 * This ensures the document number is always included in the main title area.
 */
const dialogTitle = computed(() => {
    const docNum = props.documentNo || 'N/A';
    // ✅ FIX: Concatenating the static header with the dynamic document number.
    return `Document Timeline Tracker: ${docNum}`; 
});

/**
* Maps the raw backend response data to the final structure.
*/
const enrichTimelineData = (data: any[]): TimelineItem[] => {
  return data.map(item => {
    let antStatus: 'complete' | 'process' | 'wait' | 'error' = 'complete';

    // Set status based on compliance. 'No Compliance Required' maps to 'error' color.
    if (item.compliance && item.compliance.includes('No Compliance')) {
      antStatus = 'error';
    } else if (item.status && item.status.toLowerCase().includes('process')) {
      antStatus = 'process';
    } else {
      antStatus = 'complete';
    }

    return {
      ...item,
      date: item.timestamp,
      status: antStatus,
      processedBy: item.processedBy || item.office,
    } as TimelineItem;
  });
};


const fetchTimeline = async (documentId: number | string) => {
  if (!documentId) {
   timelineData.value = [];
   return;
  }

  isLoading.value = true
  fetchError.value = null
  timelineData.value = []

  try {
    const response = await apiClient.get(`/dms/documents/${documentId}/timeline`)

    // The backend must ensure this data is chronologically sorted.
    timelineData.value = enrichTimelineData(response.data)

  } catch (error: any) {
    console.error("Error fetching document timeline:", error)
    fetchError.value = error.response?.data?.message || 'Failed to load document timeline.'
  } finally {
    isLoading.value = false
  }
}

// Watch for prop changes to fetch data when the dialog opens
watch(() => props.isOpen, (newVal) => {
 if (newVal && props.documentId) {
  fetchTimeline(props.documentId)
 } else if (!newVal) {
  timelineData.value = []
  fetchError.value = null
 }
})

// Also watch for documentId change when the dialog is already open
watch(() => props.documentId, (newId) => {
  if (props.isOpen && newId) {
    fetchTimeline(newId)
  }
})


const getStatusColor = (status: string) => {
 switch (status) {
  case 'complete':
   return 'green'
  case 'process':
   return 'blue'
  case 'wait':
   return 'gold'
  case 'error':
    return 'red' 
  default:
   return 'gray'
 }
}

const formatDate = (dateString: string) => {
  // Robust date parsing to handle missing/invalid strings (e.g., 'Invalid Date' display fix)
  if (!dateString || dateString.toLowerCase() === 'n/a' || dateString.includes('0000-00-00')) return 'N/A';
  try {
    const date = new Date(dateString);

    // Check if the date object is valid
    if (isNaN(date.getTime())) {
      return 'Invalid Date Format';
    }

    return date.toLocaleString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: 'numeric',
      minute: 'numeric',
      hour12: true
    })
  } catch (e) {
    return 'Invalid Date Format';
  }
}
</script>

<template>
 <Dialog
  :is-open="isOpen"
  type="drawer"
  position="right"
      :title="dialogTitle"
      :description="description" 
  :close-on-overlay-click="false"
  @close="emit('close')"
  class="w-full max-w-2xl"
 >
    <div v-if="!documentNo" class="p-6 text-center text-gray-500">
        **Document Number not loaded.** Please ensure the parent component passes the `documentNo` prop.
    </div>

  <div v-else-if="isLoading" class="p-6 overflow-y-auto max-h-[85vh] space-y-4">
    <div
      v-for="n in 4"
      :key="n"
      class="animate-pulse flex items-start space-x-3"
    >
      <div class="mt-1 w-4 h-4 bg-gray-300 rounded-full flex-shrink-0"></div>
      <div class="flex-1 space-y-3">
        <div class="flex items-center space-x-3 mb-2">
          <div class="h-4 bg-gray-200 rounded w-20"></div>
          <div class="h-4 bg-gray-300 rounded w-16"></div>
        </div>
        <div class="h-3 bg-gray-200 rounded w-32"></div>
        <div class="flex items-center space-x-2">
          <UserOutlined class="w-4 h-4 text-gray-300"/>
          <div class="h-3 bg-gray-200 rounded w-24"></div>
        </div>
        <div class="h-4 bg-gray-200 rounded w-full"></div>
        <div class="bg-gray-100 rounded p-3 space-y-2">
          <div class="h-3 bg-gray-300 rounded w-1/2"></div>
          <div class="flex justify-between">
            <div class="h-3 bg-gray-300 rounded w-2/5"></div>
            <div class="h-4 bg-gray-300 rounded w-1/5"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div v-else-if="fetchError" class="p-6 text-center text-red-500">
    Error: {{ fetchError }}
  </div>
  <div v-else-if="timelineData.length === 0" class="p-6 text-center text-gray-500">
    No timeline data available for this document.
   </div>

  <div v-else class="p-6 overflow-y-auto max-h-[85vh]">
   <a-timeline>
    <a-timeline-item
     v-for="(item, index) in timelineData"
     :key="item.date + index"
     :color="getStatusColor(item.status)"
    >
     <template #dot>
      <check-circle-outlined v-if="item.status === 'complete' || item.status === 'error'" />
      <clock-circle-outlined v-else />
     </template>

     <div class="mb-4">
      <div class="flex items-center justify-between mb-2">
       <div class="flex items-center space-x-2">
        <span class="font-medium text-gray-900">{{ item.office }}</span>
        <a-tag :color="getStatusColor(item.status)">
         {{
          item.status === 'complete' || item.status === 'error' ? 'Completed' :
          item.status === 'process' ? 'In Progress' :
          'Pending'
         }}
        </a-tag>
       </div>
      </div>
      <span class="text-sm text-gray-500">{{ formatDate(item.date) }}</span>

      <div class="flex items-center space-x-2 mb-2">
       <UserOutlined class="text-gray-500 mb-1"/>
       <p class="text-sm text-gray-600">{{ item.processedBy || 'System' }}</p>
      </div>

      <p class="text-gray-600 mb-3">{{ item.description }}</p>

      <a-card class="bg-gray-50" size="small">
       <div class="flex justify-between mb-2">
        <span class="text-sm text-gray-600">{{ item.referral }}</span>
        <span class="text-sm text-gray-600">Compliance to Instruction</span>
       </div>
       <div class="flex justify-between">
        <span class="text-gray-500">Processed by {{ item.processedBy }}</span>
        <a-tag :color="item.compliance === 'Compliant' ? 'success' : item.compliance && item.compliance.includes('No Compliance') ? 'error' : 'warning'">
         {{ item.compliance || 'N/A' }}
        </a-tag>
       </div>
      </a-card>
     </div>
    </a-timeline-item>
   </a-timeline>

   <div v-if="timelineData.length > 0" class="mt-6 text-sm text-gray-500 flex justify-center items-center">
    <clock-circle-outlined class="mr-1" />
    Last updated: **{{ formatDate(timelineData[timelineData.length - 1].date) }}**
   </div>
  </div>
 </Dialog>
</template>
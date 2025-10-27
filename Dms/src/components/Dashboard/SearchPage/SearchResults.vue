<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
// 🚨 Import Modal/Button components
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import Button from '@/components/ui/button/Button.vue'
import { EyeIcon, PencilSquareIcon, MapPinIcon, TrashIcon } from '@heroicons/vue/24/outline'
import Pagination from '@/components/ui/pagination/Pagination.vue'
import apiClient from '@/services/api'
import ViewDocumentDrawer from '@/components/Dashboard/IncomingDocuments/IncomingDocument(ForView)/ViewDocumentDrawer.vue'
import DocumentTimelineTracker from '@/components/Dashboard/TimelineTracker/DocumentTimelineTracker.vue'
// 🚨 Import AuthStore
import { useAuthStore } from '@/components/store/authStore'
// Assuming you have a toast notification utility
import toast from '@/components/ui/message/toast'


const documents = ref([])
const totalItems = ref(0)
const isLoading = ref(false)
const fetchError = ref(null)

const route = useRoute()
const searchQuery = computed(() => route.query.q || '')

const currentPage = ref(1)
const itemsPerPage = ref(10)

const isDrawerOpen = ref(false)
const selectedDocument = ref(null)

const isTimelineOpen = ref(false)
const selectedDocumentId = ref(null)
const selectedDocumentNo = ref(null)

// --- AUTH AND DELETE STATE ---
const authStore = useAuthStore()
// 🚨 Computed property to check for Admin role (assuming lowercase 'admin' from model)
const isAdmin = computed(() => authStore.user.value?.role === 'admin')

// 🚨 STATE FOR CONFIRMATION MODAL
const isConfirmModalOpen = ref(false)
const docToDelete = ref(null)

const fetchDocuments = async () => {
  if (!searchQuery.value) {
    documents.value = []
    totalItems.value = 0
    return
  }

  isLoading.value = true
  fetchError.value = null

  try {
    const response = await apiClient.get('/dms/documents', {
      params: {
        page: currentPage.value,
        per_page: itemsPerPage.value,
        search: searchQuery.value,
        sort_by: 'updated_at',
        sort_order: 'DESC',
      }
    })

    documents.value = response.data.data.map(doc => ({
      ...doc,
      id: doc.incoming_initial_id,
      docNo: doc.document_no,
      subject: doc.subject || 'No Subject',
    }))
    totalItems.value = response.data.total
  } catch (error) {
    console.error('Error fetching search results:', error)
    fetchError.value = error.response?.data?.message || 'Failed to load documents. Please check your API connection.'
    documents.value = []
    totalItems.value = 0
  } finally {
    isLoading.value = false
  }
}

const openViewDrawer = (document) => {
  selectedDocument.value = document
  isDrawerOpen.value = true
}

const openTimeline = (document) => {
  selectedDocumentId.value = document.id
  selectedDocumentNo.value = document.docNo
  isTimelineOpen.value = true
}

const closeTimeline = () => {
  isTimelineOpen.value = false
  selectedDocumentId.value = null
  selectedDocumentNo.value = null
}

// 🚨 NEW: Function to open the confirmation modal
const initiateDelete = (document) => {
  if (!isAdmin.value) {
    // Using toast instead of alert for better UX, assuming it's available.
    toast.addToast({
      title: 'Permission Denied',
      description: 'Only Administrators can delete documents.',
      type: 'error',
    })
    return;
  }
  docToDelete.value = document;
  isConfirmModalOpen.value = true;
}

// 🚨 NEW: Function executed when user confirms deletion
const confirmDelete = async () => {
  const doc = docToDelete.value;
  if (!doc) return;

  isConfirmModalOpen.value = false;
  isLoading.value = true;

  try {
    await apiClient.delete(`/dms/documents/${doc.id}`); // Use aliased 'id' (incoming_initial_id)
    
    toast.addToast({
      title: 'Success!',
      description: `Document ${doc.docNo} deleted successfully.`,
      type: 'success',
    });
    
    fetchDocuments(); // Refresh the list
  } catch (error) {
    console.error('Deletion failed:', error);
    toast.addToast({
      title: 'Deletion Failed',
      description: error.response?.data?.message || 'Failed to delete document. Please check server logs.',
      type: 'error',
    });
  } finally {
    docToDelete.value = null;
    // isLoading.value is handled by fetchDocuments() at the end
  }
}

// 🚨 NEW: Function to cancel deletion
const cancelDelete = () => {
  isConfirmModalOpen.value = false;
  docToDelete.value = null;
}


watch(searchQuery, () => {
  currentPage.value = 1
  fetchDocuments()
}, { immediate: true })

watch([currentPage, itemsPerPage], () => {
  fetchDocuments()
})

onMounted(() => {
  if (searchQuery.value) {
    fetchDocuments()
  }
})

const handlePageChange = (page) => {
  currentPage.value = page
}

const handleItemsPerPageChange = (items) => {
  itemsPerPage.value = items
  currentPage.value = 1
}


const documentsToDisplay = computed(() => documents.value)

</script>

<template>
  <div class="p-4 bg-gray-50 min-h-screen">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Search Results</h1>

    <div v-if="searchQuery" class="mb-4">
      <span class="text-lg text-gray-600">Showing results for: </span>
      <span class="text-lg font-semibold text-green-600">"{{ searchQuery }}"</span>
    </div>

    <div v-if="isLoading" class="pb-10">
      <div class="hidden lg:block overflow-x-auto bg-white rounded-lg shadow">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-100">
            <tr>
              <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                Document No.</th>
              <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                Subject</th>
              <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200 animate-pulse">
            <tr v-for="n in itemsPerPage" :key="n">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                <div class="h-4 bg-gray-200 rounded w-24 mx-auto"></div>
              </td>
              <td class="px-6 py-4 text-sm text-center max-w-xs">
                <div class="h-4 bg-gray-200 rounded w-full max-w-sm mx-auto"></div>
              </td>
              <td class="px-6 py-4 text-sm text-center">
                <div class="flex justify-center space-x-2">
                  <div class="w-8 h-8 bg-gray-200 rounded-full"></div>
                  <div class="w-8 h-8 bg-gray-200 rounded-full"></div>
                  <div class="w-8 h-8 bg-gray-200 rounded-full"></div>
                  <div v-if="isAdmin" class="w-8 h-8 bg-gray-200 rounded-full"></div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="block lg:hidden space-y-3">
        <div v-for="n in 3" :key="n"
          class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm animate-pulse space-y-3">
          <div class="h-4 bg-gray-200 rounded w-3/4"></div>
          <div class="h-4 bg-gray-200 rounded w-full"></div>
          <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
            <div class="w-8 h-8 bg-gray-200 rounded-full"></div>
            <div class="w-8 h-8 bg-gray-200 rounded-full"></div>
            <div class="w-8 h-8 bg-gray-200 rounded-full"></div>
            <div v-if="isAdmin" class="w-8 h-8 bg-gray-200 rounded-full"></div>
          </div>
        </div>
      </div>
    </div>

    <div v-else-if="fetchError" class="text-center py-10 text-red-500 text-lg">
      {{ fetchError }}
    </div>

    <div v-else-if="!searchQuery" class="text-center py-10 text-gray-500 text-lg">
      Please enter a search term to view results.
    </div>

    <div v-else-if="documentsToDisplay.length > 0" class="overflow-x-auto bg-white rounded-lg shadow">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-100">
          <tr>
            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
              Document No.</th>
            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
              Subject</th>
            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
              Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="document in documentsToDisplay" :key="document.id">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 text-center">
              {{ document.docNo }}
            </td>
            <td class="px-6 py-4 text-sm text-gray-500 max-w-lg truncate text-center">
              {{ document.subject }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
              <div class="flex justify-center space-x-2">
                <button @click="openViewDrawer(document)"
                  class="text-gray-500 hover:text-blue-600 mx-1 p-1 rounded-full hover:bg-gray-100 transition-colors duration-200"
                  title="View">
                  <EyeIcon class="w-5 h-5" />
                </button>
                <button
                  class="text-gray-500 hover:text-green-600 mx-1 p-1 rounded-full hover:bg-gray-100 transition-colors duration-200"
                  title="Edit">
                  <PencilSquareIcon class="w-5 h-5" />
                </button>

                <button v-if="isAdmin" @click="initiateDelete(document)"
                  class="text-gray-500 hover:text-red-600 mx-1 p-1 rounded-full hover:bg-gray-100 transition-colors duration-200"
                  title="Delete Document">
                  <TrashIcon class="w-5 h-5" />
                </button>

                <button @click="openTimeline(document)"
                  class="text-red-500 hover:text-red-600 mx-1 p-1 rounded-full hover:bg-gray-100 transition-colors duration-200"
                  title="Track Location">
                  <MapPinIcon class="w-5 h-5" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else class="text-center py-10 text-gray-500 text-lg">
      No documents found matching your search.
    </div>

    <Pagination v-if="documentsToDisplay.length > 0 || totalItems > 0" :total-items="totalItems"
      :initial-page="currentPage" :initial-items-per-page="itemsPerPage" @page-change="handlePageChange"
      @items-per-page-change="handleItemsPerPageChange" />

    <ViewDocumentDrawer :is-open="isDrawerOpen" :document="selectedDocument" @close="isDrawerOpen = false"
      v-if="selectedDocument" />

    <DocumentTimelineTracker :is-open="isTimelineOpen" :document-id="selectedDocumentId"
      :document-no="selectedDocumentNo" document-type="incoming" @close="closeTimeline" />

    <Dialog :is-open="isConfirmModalOpen" type="modal" title="Confirm Document Deletion" @close="cancelDelete"
      z-index="z-[10001]" :prevent-close-on-overlay-click="true">
      
      <div class="mt-2">
        <div class="flex items-start space-x-3">
          <TrashIcon class="w-6 h-6 mt-1 text-red-600 flex-shrink-0" />
          <p class="text-sm text-gray-500">
            You are about to **permanently delete** document
            <span class="font-bold text-red-700">"{{ docToDelete?.docNo }}"</span>. This action **cannot be undone**.
            <br />
            Are you sure you want to proceed?
          </p>
        </div>
      </div>

      <div class="mt-6 flex justify-end space-x-3">
        <Button @click="cancelDelete" variant="danger" class="bg-gray-200 hover:bg-gray-300 text-gray-800">
          Cancel
        </Button>
        <Button @click="confirmDelete" variant="success" :is-loading="isLoading">
          <TrashIcon class="w-5 h-5 mr-1" />
          Delete Document
        </Button>
      </div>
    </Dialog>
    </div>
</template>
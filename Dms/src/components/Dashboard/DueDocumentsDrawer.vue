<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import Dialog from '@/components/ui/Dialog/Dialog.vue'
import Pagination from '@/components/ui/pagination/Pagination.vue'
import { ClockIcon as ClockIconOutline, MagnifyingGlassIcon } from '@heroicons/vue/24/outline'
import apiClient from '@/services/api' // <-- Imported to make API calls

// Interface for documents returned by the new API endpoint /dms/due-documents
interface Document {
    id: number
    documentNo: string
    subject: string
    dueDate: string // Document Deadline or calculated deadline if ARTA is inapplicable (e.g., '2025-10-19')
    artaDeadline: string // The calculated ARTA Deadline (e.g., 'Not Applicable' or '2025-10-24')
    pendingFinalActionOffices: string[] // List of offices that still need to act
}

// Stores the structured response from the API
const reactiveDocuments = ref<{ due_today: Document[], due_tomorrow: Document[] }>({
    due_today: [],
    due_tomorrow: []
})
const isLoading = ref<boolean>(false)

const props = defineProps<{
    isOpen: boolean
}>()

const emit = defineEmits(['close'])

const searchQuery = ref<string>('')

const currentDueDocumentsPage = ref<number>(1)
const dueDocumentsItemsPerPage = ref<number>(5)

// --- NEW FETCH LOGIC ---
const fetchDueDocuments = async () => {
    if (!props.isOpen) return
    isLoading.value = true
    // Reset pagination and data before fetching new results
    currentDueDocumentsPage.value = 1
    reactiveDocuments.value = { due_today: [], due_tomorrow: [] }

    try {
        // Fetch data from the new API endpoint that handles all due/pending logic
        const response = await apiClient.get('/dms/due-documents')
        reactiveDocuments.value = response.data
    } catch (error) {
        console.error('Error fetching due documents:', error)
        reactiveDocuments.value = { due_today: [], due_tomorrow: [] }
    } finally {
        isLoading.value = false
    }
}

// Fetch data when the drawer opens
watch(() => props.isOpen, (newValue) => {
    if (newValue) {
        fetchDueDocuments()
    }
}, { immediate: true })

onMounted(() => {
    // Initial fetch for the first load
    fetchDueDocuments()
})

// --- COMPUTED FILTERS (Based on API response structure) ---

// Filter logic applied to documents due today
const filteredDueTodayDocuments = computed<Document[]>(() => {
    const docs = reactiveDocuments.value.due_today
    if (!searchQuery.value) {
        return docs
    }
    const query = searchQuery.value.toLowerCase()
    return docs.filter(
        (doc) =>
            // Search by subject
            doc.subject.toLowerCase().includes(query) ||
            // Search by document number
            doc.documentNo.toLowerCase().includes(query) ||
            // Search by any of the pending offices
            doc.pendingFinalActionOffices.join(', ').toLowerCase().includes(query)
    )
})

// Filter logic applied to documents due tomorrow
const filteredDueTomorrowDocuments = computed<Document[]>(() => {
    const docs = reactiveDocuments.value.due_tomorrow
    if (!searchQuery.value) {
        return docs
    }
    const query = searchQuery.value.toLowerCase()
    return docs.filter(
        (doc) =>
            // Search by subject
            doc.subject.toLowerCase().includes(query) ||
            // Search by document number
            doc.documentNo.toLowerCase().includes(query) ||
            // Search by any of the pending offices
            doc.pendingFinalActionOffices.join(', ').toLowerCase().includes(query)
    )
})

// --- PAGINATION AND COUNTS ---

const paginatedDueTodayDocuments = computed<Document[]>(() => {
    const start = (currentDueDocumentsPage.value - 1) * dueDocumentsItemsPerPage.value
    const end = start + dueDocumentsItemsPerPage.value
    return filteredDueTodayDocuments.value.slice(start, end)
})

const paginatedDueTomorrowDocuments = computed<Document[]>(() => {
    const start = (currentDueDocumentsPage.value - 1) * dueDocumentsItemsPerPage.value
    const end = start + dueDocumentsItemsPerPage.value
    return filteredDueTomorrowDocuments.value.slice(start, end)
})

const totalDueTodayCount = computed<number>(() => {
    return filteredDueTodayDocuments.value.length
})

const totalDueTomorrowCount = computed<number>(() => {
    return filteredDueTomorrowDocuments.value.length
})

const totalDueDocuments = computed<number>(
    () => totalDueTodayCount.value + totalDueTomorrowCount.value,
)

// --- ACTIONS ---

const handleDueDocumentsPageChange = (page: number) => {
    currentDueDocumentsPage.value = page
}

const handleDueDocumentsItemsPerPageChange = (newItemsPerPage: number) => {
    dueDocumentsItemsPerPage.value = newItemsPerPage
}

const closeDrawer = () => {
    emit('close')
    searchQuery.value = ''
    currentDueDocumentsPage.value = 1
}

watch(searchQuery, () => {
    currentDueDocumentsPage.value = 1
})

// Helper to format date string for display (optional, based on your API format)
const formatDueDate = (doc: Document): string => {
    if (doc.artaDeadline?.toUpperCase() !== 'NOT APPLICABLE') {
        return doc.artaDeadline;
    }
    // Fallback to the document's general due date
    try {
        // Assume dueDate is in YYYY-MM-DD format from PHP's toDateString()
        const date = new Date(doc.dueDate + 'T00:00:00'); // Append T00:00:00 for safe parsing
        return date.toLocaleDateString('en-US', {
            month: '2-digit',
            day: '2-digit',
            year: 'numeric',
        });
    } catch (e) {
        return doc.dueDate || 'N/A';
    }
}
</script>

<template>
    <Dialog :isOpen="props.isOpen" type="drawer" title="Due Documents"
        title-description="Review documents with upcoming or past-due deadlines." :icon="ClockIconOutline"
        position="right" :closeOnOverlayClick="true" @close="closeDrawer">
        <div class="flex flex-col h-full">
            <div class="flex justify-end items-center mb-4">
                <div class="relative w-full">
                    <input type="text" placeholder="Search documents or pending offices..."
                        class="w-full pl-10 pr-4 py-2 text-black text-sm border border-gray-300 rounded-full focus:outline-none focus:ring-2 focus:ring-green-500"
                        v-model="searchQuery" />
                    <MagnifyingGlassIcon
                        class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5" />
                </div>
            </div>

            <div class="flex-grow bg-gray-50 overflow-y-auto">
                <div v-if="isLoading" class="text-center p-8 text-gray-500">
                    <svg class="w-8 h-8 animate-spin mx-auto text-teal-500" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24">
                        <path fill="currentColor" d="M12 4V2A10 10 0 0 0 2 12h2a8 8 0 0 1 8-8z" />
                    </svg>
                    Loading documents...
                </div>
                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4 p-2">

                    <div class="flex flex-col">
                        <div
                            class="bg-teal-500 text-white p-3 rounded-t-lg font-semibold text-center sticky top-0 z-10">
                            <h3 class="text-lg">DOCUMENTS DUE TODAY</h3>
                            <p class="text-sm">{{ totalDueTodayCount }} documents require action today</p>
                        </div>
                        <div class="space-y-4 py-4">
                            <div class="bg-white rounded-lg shadow p-4 border border-gray-200"
                                v-for="doc in paginatedDueTodayDocuments" :key="doc.id">
                                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-2">
                                    <span class="text-xs text-gray-500">
                                        Due Date: {{ formatDueDate(doc) }}
                                    </span>
                                    <span
                                        class="text-xs text-red-500 flex items-center gap-1 mt-2 sm:mt-0 font-semibold">
                                        <ClockIconOutline class="w-3 h-3" /> Due Today
                                    </span>
                                </div>
                                <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ doc.subject }}</h3>
                                <p class="text-xs text-gray-600 mb-2">
                                    <span class="font-semibold">Pending Office(s):</span> {{
                                        doc.pendingFinalActionOffices.join(', ') }}
                                </p>
                                <div class="flex justify-end">
                                    <a href="#" class="text-xs text-blue-500 hover:underline">View Details ({{
                                        doc.documentNo }})</a>
                                </div>
                            </div>
                            <div v-if="paginatedDueTodayDocuments.length === 0" class="text-center text-gray-500 py-4">
                                <span v-if="searchQuery && totalDueTodayCount === 0">No 'Due Today' documents match your
                                    search.</span>
                                <span v-else-if="!searchQuery && totalDueTodayCount === 0">No documents due
                                    today.</span>
                                <span v-else>No 'Due Today' documents on this page.</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col">
                        <div
                            class="bg-blue-500 text-white p-3 rounded-t-lg font-semibold text-center sticky top-0 z-10">
                            <h3 class="text-lg">DOCUMENTS DUE TOMORROW</h3>
                            <p class="text-sm">{{ totalDueTomorrowCount }} documents require action tomorrow</p>
                        </div>
                        <div class="space-y-4 py-4">
                            <div class="bg-white rounded-lg shadow p-4 border border-gray-200"
                                v-for="doc in paginatedDueTomorrowDocuments" :key="doc.id">
                                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-2">
                                    <span class="text-xs text-gray-500">
                                        Due Date: {{ formatDueDate(doc) }}
                                    </span>
                                    <span
                                        class="text-xs text-orange-500 flex items-center gap-1 mt-2 sm:mt-0 font-semibold">
                                        <ClockIconOutline class="w-3 h-3" /> Due Tomorrow
                                    </span>
                                </div>
                                <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ doc.subject }}</h3>
                                <p class="text-xs text-gray-600 mb-2">
                                    <span class="font-semibold">Pending Office(s):</span> {{
                                        doc.pendingFinalActionOffices.join(', ') }}
                                </p>
                                <div class="flex justify-end">
                                    <a href="#" class="text-xs text-blue-500 hover:underline">View Details ({{
                                        doc.documentNo }})</a>
                                </div>
                            </div>
                            <div v-if="paginatedDueTomorrowDocuments.length === 0"
                                class="text-center text-gray-500 py-4">
                                <span v-if="searchQuery && totalDueTomorrowCount === 0">No 'Due Tomorrow' documents
                                    match your search.</span>
                                <span v-else-if="!searchQuery && totalDueTomorrowCount === 0">No documents due
                                    tomorrow.</span>
                                <span v-else>No 'Due Tomorrow' documents on this page.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="!isLoading && totalDueDocuments > 0" class="p-3 border-t bg-white">
                <Pagination :total-items="totalDueDocuments" :initial-page="currentDueDocumentsPage"
                    :initial-items-per-page="dueDocumentsItemsPerPage" @page-change="handleDueDocumentsPageChange"
                    @items-per-page-change="handleDueDocumentsItemsPerPageChange" />
            </div>
        </div>
        <template #footer>
            <div class="flex justify-between items-center w-full">
                <span class="text-sm text-gray-500">Total: {{ totalDueDocuments }} documents requiring attention.</span>
                <button @click="closeDrawer"
                    class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 transition-colors">
                    Close
                </button>
            </div>
        </template>
    </Dialog>
</template>

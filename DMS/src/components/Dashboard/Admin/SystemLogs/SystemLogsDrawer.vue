<script setup lang="ts">
import { ref, watch, computed, onMounted } from 'vue';
import Dialog from '@/components/ui/Dialog/Dialog.vue';
import Pagination from '@/components/ui/pagination/Pagination.vue';
import { CalendarDaysIcon, MagnifyingGlassIcon } from '@heroicons/vue/24/outline';
import { fetchSystemLogsApi } from '@/components/store/ManageUser';

const props = defineProps<{
    isOpen: boolean;
}>();

const emit = defineEmits(['close']);

const searchQuery = ref<string>('');
const currentLogsPage = ref<number>(1);
const logsItemsPerPage = ref<number>(10);
const allSystemLogs = ref([]);
const isLoading = ref(true);

const fetchLogs = async () => {
    isLoading.value = true;
    try {
        const logs = await fetchSystemLogsApi();
        allSystemLogs.value = logs.map(log => {
            // Check if the activity string contains a document number
            const docNumberRegex = /(20\d{2}-\d{2}-\d{4})$/;
            const match = log.action.match(docNumberRegex);
            let formattedActivity = log.action;
            let documentNumber = null;

            if (match) {
                // Remove the document number from the original string
                formattedActivity = log.action.replace(docNumberRegex, '').trim();
                documentNumber = match[0];
            }

            return {
                id: log.logs_id,
                user: log.action_author,
                activity: formattedActivity,
                documentNumber: documentNumber,
                time: new Date(log.created_at).toLocaleString('en-US', {
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: 'numeric',
                    hour12: true,
                }),
            };
        });
    } catch (error) {
        console.error('Failed to fetch system logs:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    if (props.isOpen) {
        fetchLogs();
    }
});

watch(() => props.isOpen, (newVal) => {
    if (newVal) {
        fetchLogs();
    }
});

const filteredLogs = computed(() => {
    const query = searchQuery.value.toLowerCase();
    return allSystemLogs.value.filter(log =>
        log.user.toLowerCase().includes(query) ||
        log.activity.toLowerCase().includes(query) ||
        (log.documentNumber && log.documentNumber.toLowerCase().includes(query))
    );
});

const paginatedLogs = computed(() => {
    const start = (currentLogsPage.value - 1) * logsItemsPerPage.value;
    const end = start + logsItemsPerPage.value;
    return filteredLogs.value.slice(start, end);
});

const totalFilteredLogs = computed(() => filteredLogs.value.length);

const handlePageChange = (page: number) => {
    currentLogsPage.value = page;
};

const handleItemsPerPageChange = (newItemsPerPage: number) => {
    logsItemsPerPage.value = newItemsPerPage;
    currentLogsPage.value = 1;
};

const closeDrawer = () => {
    emit('close');
    searchQuery.value = '';
    currentLogsPage.value = 1;
};

watch(searchQuery, () => {
    currentLogsPage.value = 1;
});
</script>

<template>
    <Dialog
        :isOpen="props.isOpen"
        type="drawer"
        title="System Logs"
        title-description="Track all system activities and user actions"
        :icon="CalendarDaysIcon"
        position="right"
        :closeOnOverlayClick="true"
        @close="closeDrawer"
        drawer-md-width="925px"
    >
        <div class="flex flex-col h-full">
            <div class="flex justify-end items-center mb-4">
                <div class="relative w-full">
                    <input
                        type="text"
                        placeholder="Search logs..."
                        class="w-full pl-10 pr-4 py-2 text-black text-sm border border-gray-300 rounded-full focus:outline-none focus:ring-2 focus:ring-green-500"
                        v-model="searchQuery"
                    />
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
                </div>
            </div>

            <div class="flex-grow bg-gray-50 overflow-y-auto p-2 border rounded-lg">
                <div v-if="isLoading" class="animate-pulse">
                    <div class="flex items-center space-x-4 p-4 border-b border-gray-200" v-for="i in 5" :key="i">
                        <div class="h-10 w-10 bg-gray-200 rounded-full"></div>
                        <div class="flex-1 space-y-2 py-1">
                            <div class="h-4 bg-gray-200 rounded w-3/4"></div>
                            <div class="h-4 bg-gray-200 rounded w-5/6"></div>
                        </div>
                    </div>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50 sticky top-0">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Activity</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                            </tr>
                        </thead>
                        <tbody v-if="paginatedLogs.length === 0" class="bg-white divide-y divide-gray-200">
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No logs found.
                                </td>
                            </tr>
                        </tbody>
                        <tbody v-else class="bg-white divide-y divide-gray-200">
                            <tr v-for="(log, index) in paginatedLogs" :key="log.id">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="flex items-center">
                                        <div class="h-8 w-8 rounded-full flex-shrink-0 flex items-center justify-center text-white font-semibold text-xs"
                                             :style="{ backgroundColor: ['#4b5563', '#10b981', '#3b82f6', '#f97316', '#ef4444', '#06b6d4', '#6366f1', '#eab308', '#22c55e', '#f59e0b'][index % 10] }">
                                            {{ log.user.split(' ').map(n => n[0]).join('') }}
                                        </div>
                                        <div class="ml-4 truncate max-w-[200px]">{{ log.user }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 text-center">
                                    <div>{{ log.activity }}</div>
                                    <div v-if="log.documentNumber" class="text-gray-500">
                                        {{ log.documentNumber }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">{{ log.time }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-between items-center w-full mt-4">
                <span class="text-sm text-gray-500">
                    Total: {{ totalFilteredLogs }} logs.
                </span>
                <Pagination
                    :total-items="totalFilteredLogs"
                    :initial-page="currentLogsPage"
                    :initial-items-per-page="logsItemsPerPage"
                    @page-change="handlePageChange"
                    @items-per-page-change="handleItemsPerPageChange"
                />
            </div>

        </div>

        <template #footer>
            <div class="flex justify-end items-center w-full">
                <button
                    @click="closeDrawer"
                    class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 transition-colors"
                >
                    Close
                </button>
            </div>
        </template>
    </Dialog>
</template>

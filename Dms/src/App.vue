<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/components/store/authStore';
import SideBar from '@/components/ui/Sidebar/SideBar.vue';
import Header from '@/components/ui/Header/Header.vue';
import ToastNotification from '@/components/ui/message/ToastNotification.vue';
// import ChatWidget from '@/components/ui/chat/ChatWidget.vue';
import toast from '@/components/ui/message/toast';

const isSidebarOpen = ref(false);
const route = useRoute();
const authStore = useAuthStore();

const toasts = computed(() => toast.state.toasts);

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};

// Check if the current page is a public page based on its meta property or name
const isPublicPage = computed(() => {
  const publicPaths = [
    '/',
    '/landingpage',
    '/login',
    '/forgot-password',
    '/reset-password'
  ];

  // A route is a public page if its name is 'NotFound' or its path is in the public list.
  return route.name === 'NotFound' || publicPaths.includes(route.path.toLowerCase());
});

// A computed property to determine if the chat widget should be shown
// const shouldShowChat = computed(() => authStore.isAuthenticated && !isPublicPage.value);
</script>

<template>
    <div class="app-container">
        <Transition name="fade" mode="out-in">
            <div :key="route.path" class="h-full">
                <ToastNotification :toasts="toasts" />

                <!-- Use v-if to conditionally render the public layout -->
                <div v-if="isPublicPage" class="h-full">
                    <router-view />
                </div>

                <!-- Use v-else to conditionally render the authenticated layout -->
                <div v-else class="flex h-screen overflow-hidden">
                    <SideBar
                        :isSidebarOpen="isSidebarOpen"
                        @toggle-sidebar="toggleSidebar"
                    />
                    <div class="flex-1 flex flex-col overflow-hidden">
                        <Header @toggle-sidebar="toggleSidebar" />
                        <main class="p-4 overflow-y-auto">
                            <router-view />
                        </main>
                    </div>
                </div>

                <!-- ChatWidget is rendered only for authenticated users on private pages -->
                <!-- <ChatWidget v-if="shouldShowChat" /> -->
            </div>
        </Transition>
    </div>
</template>

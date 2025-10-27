import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import { useAuthStore } from '@/components/store/authStore';
import Antd from 'ant-design-vue';
import toast from '@/components/ui/message/toast';
// import Echo from 'laravel-echo';
// import Pusher from 'pusher-js';
import 'vue-loading-overlay/dist/css/index.css';

// These are no longer initialized at the top level
// window.Pusher = Pusher;
// window.Echo = ...

async function initializeApp() {
  const app = createApp(App);
  const authStore = useAuthStore();

  app.use(Antd);
  app.use(router);
  app.config.globalProperties.$toast = toast;

  try {
    await authStore.initAuth();
    console.log('Auth initialized:', {
      isAuthenticated: authStore.isAuthenticated,
      user: authStore.user?.name,
    });

    // // Initialize Echo ONLY if user is authenticated and token is available
    // if (authStore.isAuthenticated && authStore.token) {
    //   window.Pusher = Pusher;
    //   window.Echo = new Echo({
    //     broadcaster: 'pusher',
    //     key: '95caac86369b3f81b8a6',
    //     cluster: 'ap1',
    //     wsHost: window.location.hostname,
    //     wsPort: 6001,
    //     forceTLS: false,
    //     disableStats: true,
    //     encrypted: false,
    //     enabledTransports: ['ws', 'wss'],
    //     auth: {
    //       headers: {
    //         Authorization: `Bearer ${authStore.token}`,
    //         'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
    //       },
    //     },
    //   });

    //   // Add error handling for Echo after initialization
    //   window.Echo.connector.pusher.connection.bind('error', (err) => {
    //     console.error('Pusher connection error:', err);
    //   });
    // }
  } catch (error) {
    console.error('Failed to initialize auth:', error);
  }

  app.mount('#app');
}

initializeApp().catch(console.error);

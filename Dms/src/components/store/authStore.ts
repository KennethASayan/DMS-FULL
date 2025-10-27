import { ref, computed, watchEffect } from 'vue';
import type { User } from '@/types/user';
import toast from '@/components/ui/message/toast';
import apiClient from '@/services/api';

interface AuthState {
  user: User | null;
  token: string | null;
  isAuthenticated: boolean;
  sidebarActive: boolean;
}

const state = ref<AuthState>({
  user: null,
  token: null,
  isAuthenticated: false,
  sidebarActive: true,
});

const loading = ref(false);
const error = ref<string | null>(null);
const initialized = ref(false);

const { addToast } = toast;

/**
 * Sets the authentication state with user data and token.
 */
function setAuth(authUser: User, authToken: string, rememberMe: boolean) {
  state.value.user = { ...authUser };
  state.value.token = authToken;
  state.value.isAuthenticated = true;

  // Only store the token for persistence
  localStorage.setItem('auth_token', authToken);
  localStorage.setItem('remember_me', rememberMe.toString());

  // Set token in API client
  apiClient.defaults.headers.common['Authorization'] = `Bearer ${authToken}`;
  console.log('Auth token stored in localStorage successfully.');
}

/**
 * Clears all authentication data from the state and local storage.
 */
function clearAuth() {
  console.log('Clearing auth data');
  state.value.user = null;
  state.value.token = null;
  state.value.isAuthenticated = false;

  // Clear token from API client
  delete apiClient.defaults.headers.common['Authorization'];

  // Clear from localStorage
  localStorage.removeItem('auth_token');
  localStorage.removeItem('remember_me');
  localStorage.removeItem('sidebar_active');
}

/**
 * Validates the current session by checking the token with the server.
 */
async function validateSession(): Promise<boolean> {
  console.log('Starting session validation...');

  try {
    const token = localStorage.getItem('auth_token');

    if (!token) {
      console.log('No token found during validation');
      clearAuth();
      return false;
    }

    // Set token in API client before making request
    apiClient.defaults.headers.common['Authorization'] = `Bearer ${token}`;

    const response = await apiClient.get('/dms/me');
    const userData = response.data.user;

    if (!userData) {
      console.log('No user data returned from server');
      clearAuth();
      return false;
    }

    // Update state with fresh data from the server.
    state.value.user = userData;
    state.value.token = token;
    state.value.isAuthenticated = true;
    console.log('Session validation successful');

    return true;
  } catch (error: any) {
    console.error('Session validation error:', error);
    clearAuth();
    return false;
  }
}

/**
 * Handles user login and sets the authentication state.
 */
async function login(department: string, password: string, rememberMe: boolean = false): Promise<boolean> {
  loading.value = true;
  error.value = null;

  try {
    console.log('Attempting login for department:', department);

    const response = await apiClient.post('/dms/login', {
      department,
      password,
    });

    const user: User = response.data.user;
    const token: string = response.data.token ?? '';

    console.log('Login successful for user:', user.name || user.fullName);

    setAuth(user, token, rememberMe);
    setSidebarState(true);

    addToast({
      title: 'Login Successful',
      description: `Welcome back, ${user.name || user.fullName}!`,
    });
    return true;
  } catch (e: any) {
    console.error('Login error:', e);
    const errorMessage = e.response?.data?.message || 'An unexpected error occurred during login.';
    addToast({
      title: 'Login Failed',
      description: errorMessage,
      type: 'error',
    });
    return false;
  } finally {
    loading.value = false;
  }
}

/**
 * Logs the user out and clears the session.
 */
async function logout(router?: any) {
  loading.value = true;
  try {
    const token = state.value.token;
    if (token) {
      apiClient.defaults.headers.common['Authorization'] = `Bearer ${token}`;
      await apiClient.post('/dms/logout');
    }
  } catch (e: any) {
    console.error('Logout error:', e);
  }

  clearAuth();

  addToast({
    title: 'Logged Out',
    description: 'You have been successfully logged out.',
    type: 'info',
  });

  if (router) {
    await router.push('/LandingPage');
  }

  loading.value = false;
}

/**
 * Initializes the authentication state on app load.
 */
async function initAuth(): Promise<void> {
  if (initialized.value) {
    console.log('Auth already initialized, skipping...');
    return;
  }

  console.log('Initializing auth state...');
  loading.value = true;

  try {
    const storedToken = localStorage.getItem('auth_token');

    if (!storedToken) {
      console.log('No stored token found');
      clearAuth();
      return;
    }

    console.log('Found stored token, validating with server...');
    const isValid = await validateSession();

    if (!isValid) {
      console.log('Stored token is invalid, clearing auth');
      clearAuth();
    }
  } catch (error) {
    console.error('💥 Critical error in auth initialization:', error);
    clearAuth();
  } finally {
    initialized.value = true;
    loading.value = false;
    console.log('Auth initialization completed:', {
      authenticated: state.value.isAuthenticated,
      user: state.value.user?.name || 'None',
      hasToken: !!state.value.token
    });
  }
}

/**
 * Sets the sidebar's active state.
 */
function setSidebarState(isActive: boolean) {
  state.value.sidebarActive = isActive;
  if (state.value.isAuthenticated) {
    localStorage.setItem('sidebar_active', isActive.toString());
  }
}

/**
 * Gets the current authenticated user's department name.
 */
function getCurrentUserDepartment(): string {
  return state.value.user?.department || '';
}

/**
 * Refreshes the user data from the server.
 */
async function refreshUserData(): Promise<boolean> {
  if (!state.value.isAuthenticated || !state.value.token) {
    return false;
  }

  try {
    const response = await apiClient.get('/dms/me');
    const userData = response.data.user;

    state.value.user = userData;

    return true;
  } catch (error) {
    console.error('Failed to refresh user data:', error);
    return false;
  }
}

export function useAuthStore() {
  watchEffect(() => {
    if (state.value.isAuthenticated) {
      localStorage.setItem('sidebar_active', state.value.sidebarActive.toString());
    }
  });

  return {
    user: computed(() => state.value.user),
    token: computed(() => state.value.token),
    isAuthenticated: computed(() => state.value.isAuthenticated),
    sidebarActive: computed(() => state.value.sidebarActive),
    loading: computed(() => loading.value),
    error: computed(() => error.value),
    initialized: computed(() => initialized.value),

    setAuth,
    clearAuth,
    initAuth,
    login,
    logout,
    setSidebarState,
    getCurrentUserDepartment,
    validateSession,
    refreshUserData,
  };
}

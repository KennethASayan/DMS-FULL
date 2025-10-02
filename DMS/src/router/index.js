import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/components/store/authStore'
import LandingPage from '../views/LandingPage.vue'
import LoginPage from '../views/LoginPage.vue'
import Dashboard from '../views/Dashboard.vue'
import SettingsPage from '../views/SettingPage.vue'
import IncomingDocuments from '../components/Dashboard/IncomingDocuments/IncomingDocuments.vue'
import InternalDocuments from '../components/Dashboard/InternalDocuments(approval)/internaldocuments.vue'
import FinancialDocuments from '../components/Dashboard/FinancialDocuments/financialdocuments.vue'
import ActivityReports from '../components/Dashboard/InternalDocuments(activity)/internaldocuments.vue'
import ActedCases from '../components/Dashboard/ActedCases/actedcases.vue'
import ManageUsers from '../components/Dashboard/Admin/Manageusers/ManageUsers.vue'
import SearchPage from '../components/Dashboard/SearchPage/SearchResults.vue'
import GenerateReports from '../components/Dashboard/GenerateReports/GenerateReports.vue'

const routes = [
    {
        path: '/LandingPage',
        name: 'LandingPage',
        component: LandingPage,
        meta: { requiresAuth: false, isPublicPage: true },
    },
    {
        path: '/login',
        name: 'LoginPage',
        component: LoginPage,
        meta: { requiresAuth: false, isPublicPage: true },
    },
    {
        path: '/forgot-password',
        name: 'ForgotPassword',
        component: () => import('@/components/forgotpassword/ForgotPassword.vue'),
        meta: { requiresAuth: false, isPublicPage: true }
    },
    {
        path: '/reset-password',
        name: 'ResetPassword',
        component: () => import('@/components/forgotpassword/ResetPassword.vue'),
        meta: { requiresAuth: false, isPublicPage: true }
    },
    {
        path: '/Dashboard',
        name: 'Dashboard',
        component: Dashboard,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/settings',
        component: SettingsPage,
        redirect: '/settings/profile',
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
        children: [
            {
                path: 'profile',
                name: 'ProfileSettings',
                component: () => import('@/components/Dashboard/Settings/Profile.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            },
            {
                path: 'password',
                name: 'Password',
                component: () => import('@/components/Dashboard/Settings/Password.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            }
        ]
    },
    {
        path: '/Search-Results',
        name: 'SearchResults',
        component: SearchPage,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/Manage-users',
        name: 'ManageUsers',
        component: ManageUsers,
        meta: { requiresAuth: true, allowedRoles: ['admin'] },
    },
    {
        path: '/Incoming-documents',
        name: 'IncomingDocuments',
        component: IncomingDocuments,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/Internal-documents',
        name: 'InternalDocuments',
        component: InternalDocuments,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/Financial-documents',
        name: 'FinancialDocuments',
        component: FinancialDocuments,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/Activity-reports',
        name: 'ActivityReports',
        component: ActivityReports,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/Acted-cases',
        name: 'ActedCases',
        component: ActedCases,
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
    },
    {
        path: '/Generate-reports',
        name: 'GenerateReports',
        component: GenerateReports,
        redirect: '/Generate-reports/Summary-Incoming-Documents',
        meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
        children: [
            {
                path: 'Summary-Incoming-Documents',
                name: 'SummaryIncomingDocuments',
                component: () => import('@/components/Dashboard/GenerateReports/SummaryIncomingDocuments.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            },
            {
                path: 'Incoming-Documents-Received',
                name: 'IncomingDocumentsReceived',
                component: () => import('@/components/Dashboard/GenerateReports/IncomingDocumentsReceived.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            },
            {
                path: 'Time-Motion-Incoming-Documents-Referral',
                name: 'TimeMotionIncomingDocumentsReferral',
                component: () => import('@/components/Dashboard/GenerateReports/TimeMotionIncomingDocumentsReferral.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            },
            {
                path: 'Time-Motion-Incoming-Documents-Final-Action',
                name: 'TimeMotionIncomingDocumentsFinalAction',
                component: () => import('@/components/Dashboard/GenerateReports/TimeMotionIncomingDocumentsFinalAction.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            },
            {
                path: 'Download-Summary',
                name: 'DownloadSummary',
                component: () => import('@/components/Dashboard/GenerateReports/DownloadSummary.vue'),
                meta: { requiresAuth: true, allowedRoles: ['admin', 'user', 'guest'] },
            },
        ]
    },
    {
        path: '/',
        redirect: '/LandingPage',
        meta: { requiresAuth: false, isPublicPage: true },
    },
    {
        path: '/:catchAll(.*)',
        name: 'NotFound',
        component: () => import('@/views/NotFound.vue'),
        meta: { requiresAuth: false, isPublicPage: true },
    },
   
]

const router = createRouter({
    history: createWebHistory(),
    routes,
})


// Navigation Guard
router.beforeEach(async (to, from, next) => {
    const authStore = useAuthStore();

    try {
        if (!authStore.initialized.value) {
            await authStore.initAuth();
        }

        const isAuthenticated = authStore.isAuthenticated.value;
        const requiresAuth = to.meta.requiresAuth;
        const allowedRoles = to.meta.allowedRoles;
        const userRole = authStore.user.value?.role;


        console.log('🛡️ Router Guard:', {
            path: to.path,
            isAuthenticated,
            requiresAuth,
            allowedRoles,
            userRole,
        });

        if (to.path === '/login' && isAuthenticated) {
            console.log('➡️ Already authenticated, redirecting to Dashboard');
            next('/Dashboard');
            return;
        }

        if (requiresAuth && !isAuthenticated) {
            console.log('🔒 Authentication required, redirecting to login');
            next('/login');
            return;
        }

        if (requiresAuth && allowedRoles && userRole && !allowedRoles.includes(userRole)) {
            console.log('🚫 Unauthorized access for this role, redirecting to Dashboard');
            next('/Dashboard');
            return;
        }

        next();
    } catch (error) {
        console.error('Router guard error:', error);
        if (to.path !== '/login') {
            next('/login');
        } else {
            next();
        }
    }
});

export default router

import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AdminAgentsView from '@/views/admin/AdminAgentsView.vue'
import AdminCategoriesView from '@/views/admin/AdminCategoriesView.vue'
import AdminDashboardView from '@/views/admin/AdminDashboardView.vue'
import AdminDepartmentsView from '@/views/admin/AdminDepartmentsView.vue'
import AdminOrganizationsView from '@/views/admin/AdminOrganizationsView.vue'
import AdminPaymentsView from '@/views/admin/AdminPaymentsView.vue'
import AdminQuotationsView from '@/views/admin/AdminQuotationsView.vue'
import AdminReportsView from '@/views/admin/AdminReportsView.vue'
import AdminTicketsView from '@/views/admin/AdminTicketsView.vue'
import AdminUsersView from '@/views/admin/AdminUsersView.vue'
import AgentDashboardView from '@/views/agent/AgentDashboardView.vue'
import AgentTicketsView from '@/views/agent/AgentTicketsView.vue'
import AgentTicketWorkspaceView from '@/views/agent/AgentTicketWorkspaceView.vue'
import ForgotPasswordView from '@/views/auth/ForgotPasswordView.vue'
import LoginView from '@/views/auth/LoginView.vue'
import RegisterView from '@/views/auth/RegisterView.vue'
import ResetPasswordView from '@/views/auth/ResetPasswordView.vue'
import CreateTicketView from '@/views/requester/CreateTicketView.vue'
import MyTicketsView from '@/views/requester/MyTicketsView.vue'
import RequesterDashboardView from '@/views/requester/RequesterDashboardView.vue'
import RequesterTicketDetailView from '@/views/requester/RequesterTicketDetailView.vue'
import ServiceLocationsView from '@/views/requester/ServiceLocationsView.vue'
import UnauthorizedView from '@/views/UnauthorizedView.vue'

const routes = [
  {
    path: '/',
    redirect: () => {
      const auth = useAuthStore()
      return auth.isAuthenticated ? auth.homeRoute : '/login'
    },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guestOnly: true, title: 'Sign In — IT Helpdesk' },
  },
  {
    path: '/register',
    name: 'register',
    component: RegisterView,
    meta: { guestOnly: true, title: 'Customer Registration — IT Helpdesk' },
  },
  {
    path: '/forgot-password',
    name: 'forgot-password',
    component: ForgotPasswordView,
    meta: { guestOnly: true, title: 'Forgot Password — IT Helpdesk' },
  },
  {
    path: '/reset-password',
    name: 'reset-password',
    component: ResetPasswordView,
    meta: { title: 'Reset Password — IT Helpdesk' },
  },
  {
    path: '/requester/dashboard',
    name: 'requester.dashboard',
    component: RequesterDashboardView,
    meta: { requiresAuth: true, roles: ['requester'], title: 'Requester Dashboard' },
  },
  {
    path: '/requester/tickets',
    name: 'requester.tickets',
    component: MyTicketsView,
    meta: { requiresAuth: true, roles: ['requester'], title: 'My Tickets' },
  },
  {
    path: '/requester/tickets/create',
    name: 'requester.tickets.create',
    component: CreateTicketView,
    meta: { requiresAuth: true, roles: ['requester'], title: 'Create Ticket' },
  },
  {
    path: '/requester/tickets/:id',
    name: 'requester.tickets.show',
    component: RequesterTicketDetailView,
    meta: { requiresAuth: true, roles: ['requester'], title: 'Ticket Details' },
  },
  {
    path: '/requester/locations',
    name: 'requester.locations',
    component: ServiceLocationsView,
    meta: { requiresAuth: true, roles: ['requester'], title: 'Service Locations' },
  },
  {
    path: '/agent/dashboard',
    name: 'agent.dashboard',
    component: AgentDashboardView,
    meta: { requiresAuth: true, roles: ['agent'], title: 'Agent Dashboard' },
  },
  {
    path: '/agent/tickets',
    name: 'agent.tickets',
    component: AgentTicketsView,
    meta: { requiresAuth: true, roles: ['agent'], title: 'Assigned Tickets' },
  },
  {
    path: '/agent/tickets/:id',
    name: 'agent.tickets.workspace',
    component: AgentTicketWorkspaceView,
    meta: { requiresAuth: true, roles: ['agent'], title: 'Ticket Workspace' },
  },
  {
    path: '/admin/dashboard',
    name: 'admin.dashboard',
    component: AdminDashboardView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Admin Dashboard' },
  },
  {
    path: '/admin/agents',
    name: 'admin.agents',
    component: AdminAgentsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Agent Management' },
  },
  {
    path: '/admin/users',
    name: 'admin.users',
    component: AdminUsersView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Users Management' },
  },
  {
    path: '/admin/categories',
    name: 'admin.categories',
    component: AdminCategoriesView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Categories Management' },
  },
  {
    path: '/admin/departments',
    name: 'admin.departments',
    component: AdminDepartmentsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Departments Management' },
  },
  {
    path: '/admin/organizations',
    name: 'admin.organizations',
    component: AdminOrganizationsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Customer Organizations Management' },
  },
  {
    path: '/admin/reports',
    name: 'admin.reports',
    component: AdminReportsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Reports & Export' },
  },
  {
    path: '/admin/tickets',
    name: 'admin.tickets',
    component: AdminTicketsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'All Tickets & Smart Assignment' },
  },
  {
    path: '/admin/quotations',
    name: 'admin.quotations',
    component: AdminQuotationsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Quotation Approvals' },
  },
  {
    path: '/admin/payments',
    name: 'admin.payments',
    component: AdminPaymentsView,
    meta: { requiresAuth: true, roles: ['admin'], title: 'Payment Verification' },
  },
  {
    path: '/unauthorized',
    name: 'unauthorized',
    component: UnauthorizedView,
    meta: { requiresAuth: true, title: 'Access Denied' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchMe()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return auth.homeRoute
  }

  if (to.meta.roles && !to.meta.roles.includes(auth.role)) {
    return { name: 'unauthorized' }
  }

  return true
})

router.afterEach((to) => {
  if (to.meta?.title) {
    document.title = to.meta.title
  }
})

export default router

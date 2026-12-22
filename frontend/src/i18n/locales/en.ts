/**
 * English is the source language. Every user-facing string lives here as the
 * canonical key set; other locales mirror this structure.
 *
 * Large, self-contained domains (`personalData`, `enums`) live in sibling
 * `en-*.ts` files to keep this file within the engineering size limits
 * (see `.claude/rules/engineering.md` §6); `en`'s public shape is unchanged.
 */
import { common } from './en-common'
import { appVersion, config, theme } from './en-app-shell'
import { personalData, personalDataFieldLabels } from './en-personal-data'
import { enums } from './en-enums'
import { companies } from './en-companies'
import { companySites } from './en-company-sites'
import { operationalSites } from './en-operational-sites'
import { imports } from './en-imports'
import { activityLog } from './en-activity-log'
import { attachments } from './en-attachments'
import { filePreview } from './en-file-preview'
import { exports } from './en-exports'
import { exportRuns } from './en-export-runs'
import { table } from './en-table'
import { identityDuplicates } from './en-identity-duplicates'
import { referents, referentTypes } from './en-referents'
import { registries } from './en-registries'
import { attributes, productCategories, products } from './en-products'
import { customFields } from './en-custom-fields'
import { sectors } from './en-sectors'
import { accounting } from './en-accounting'
import { purchaseRequestLines, purchaseRequests } from './en-purchase-requests'
import { purchaseRequestPriorities } from './en-purchase-request-priorities'
import { purchaseOrderStatuses } from './en-purchase-order-statuses'
import { purchaseRequestLineStatuses } from './en-purchase-request-line-statuses'
import { purchaseOrders } from './en-purchase-orders'
import { purchaseOrderForm } from './en-purchase-order-form'
import { purchaseOrderActions } from './en-purchase-order-actions'
import { sources } from './en-sources'
import { recordMerge } from './en-record-merge'
import { vatRates } from './en-vat-rates'
import { unitsOfMeasure } from './en-units-of-measure'
import { chartOfAccounts } from './en-chart-of-accounts'
import { revenueTypes } from './en-revenue-types'
import { costTypes } from './en-cost-types'
import { hr } from './en-hr'
import { productTypologies } from './en-product-typologies'
import { tags } from './en-tags'
import { pipelineStatuses } from './en-pipeline-statuses'
import { projects } from './en-projects'
import { campaigns } from './en-campaigns'
import { leads } from './en-leads'
import { opportunities } from './en-opportunities'
import { productLines } from './en-product-lines'
import { quoteWorkflows } from './en-quote-workflows'
import { workOrderWorkflows } from './en-work-order-workflows'
import { workflowStatuses } from './en-workflow-statuses'
import { quotes } from './en-quotes'
import { quotesWithOpportunity } from './en-quotes-with-opportunity'
import { contractStatuses } from './en-contract-statuses'
import { quoteSystemStatuses } from './en-quote-system-statuses'
import { contracts } from './en-contracts'
import { workOrders } from './en-work-orders'
import { tree } from './en-tree'
import { outboundEmails } from './en-outbound-emails'
import { emailTemplates } from './en-email-templates'
import { documentBundles } from './en-document-bundles'
import { documentChecklists } from './en-document-checklists'
import { documentRequests } from './en-document-requests'
import { documentChecklistCategories } from './en-document-checklist-categories'
import { taskTemplates } from './en-task-templates'
import { supportTopics } from './en-support-topics'
import { supportRequests } from './en-support-requests'
import { tasks } from './en-tasks'
import { timeEntries } from './en-time-entries'
import {
  taskCategories,
  taskImportances,
  taskPriorities,
  taskStatuses,
  taskTypes,
} from './en-task-lookups'
import { commissionConfigurations } from './en-commission-configurations'
import { rewardTypes } from './en-reward-types'
import { rewardStatuses } from './en-reward-statuses'
import { workOrderPaymentStatuses } from './en-work-order-payment-statuses'
import { rewardedReferents } from './en-rewarded-referents'
import { fieldChangeRequests } from './en-field-change-requests'
import { documentLayouts } from './en-document-layouts'
import { dashboard } from './en-dashboard'
import { workOrderPage } from './en-work-order-page'
import { workOrderPhaseChanges } from './en-work-order-phase-changes'
import { navigation } from './en-navigation'
import { settings } from './en-settings'
import { agentSalesReport } from './en-agent-sales-report'
import { requestManagement } from './en-request-management'
import { categoryTabs } from './en-category-tabs'
import { requestStatisticsColumns } from './en-request-statistics-columns'
import { requestStatisticsFormatRules } from './en-request-statistics-format-rules'
import { enrolleeManagement } from './en-enrollee-management'
import { notes } from './en-notes'
import { richText } from './en-rich-text'
import { notifications } from './en-notifications'
import { leadImports } from './en-lead-imports'
import { businessFunctions } from './en-business-functions'
import { moduleStats, statsPanel } from './en-stats'
import { impersonation } from './en-impersonation'
import { usersDetailActions } from './en-users-detail-actions'
import { usersTaxCodeImport } from './en-users-tax-code-import'
import { permissions, permissionExplorer } from './en-permissions'
import { help } from './en-help'
import { apiIntegrations } from './en-api-integrations'
import { apiClients } from './en-api-clients'
import { aiAssistant } from './en-ai-assistant'
import {
  usersAssignment,
  usersColumnsEmployment,
  usersDetailEmployment,
  usersFormEmployment,
  usersFormEmploymentSections,
} from './en-users-employment'

export const en = {
  common,
  config,
  appVersion,
  navigation,
  theme,
  actions: {
    view: 'View',
    edit: 'Edit',
    delete: 'Delete',
    duplicate: 'Duplicate',
    clone: 'Clone',
    activity: 'Activity',
    convertToOpportunity: 'Convert to Opportunity',
    documents: 'Documents',
    notes: 'Notes',
    impersonate: 'Impersonate',
    layout: 'Attribute layout',
    generatePdf: 'Download quote',
    openContract: 'Open contract',
    transferContact: 'Transfer contact',
    forceClose: 'Force close',
    reopen: 'Reopen',
  },
  table,
  // Strings of the generic statistics panel (spec 0026). The per-module widget
  // labels live under each module's own `stats` key, merged below.
  statsPanel,
  users: {
    stats: moduleStats.users,
    taxCodeImport: usersTaxCodeImport,
    title: 'Users',
    subtitle: 'Browse, filter and manage the users of your application.',
    forbidden: "You don't have permission to view users.",
    columns: {
      id: 'ID',
      avatar: 'Avatar',
      name: 'Name',
      email: 'Email',
      roles: 'Roles',
      locale: 'Language',
      is_active: 'Active',
      created_at: 'Created at',
      user_type: 'Type',
      primary_address: 'Primary address',
      country: 'Country',
      region: 'Region',
      province: 'Province',
      city: 'City',
      primary_contact: 'Primary contacts',
      ...usersColumnsEmployment,
    },
    // Assignment configuration (assignment scope + sites), shared by form and scheda.
    assignment: usersAssignment,
    detail: {
      title: 'User details',
      subtitle: 'Details of the selected user, editable in place.',
      loadError: 'Unable to load the user. Please try again.',
      // Password row of the detail and of the create form (spec 0222).
      password: {
        label: 'Password',
        set: 'Set',
        pending: 'First sign-in pending',
        generated: 'Generated by the system and sent by email',
      },
      // First access (spec 0177).
      pendingFirstAccess: 'Awaiting first sign-in',
      resendWelcome: 'Send welcome email',
      resendWelcomeConfirm: {
        title: 'Send the welcome email?',
        description:
          'A new password will be generated and sent to {{email}}. The current password will stop working and open sessions will be closed.',
      },
      resendWelcomeSuccess: 'Welcome email sent.',
      resendWelcomeError: 'Unable to send the welcome email. Please try again.',
      // Read-only Employment section (spec 0015).
      employment: usersDetailEmployment,
      actions: usersDetailActions,
    },
    form: {
      newUser: 'New user',
      // Form identity bar (status pills next to the title).
      header: { inactive: 'Inactive' },
      avatarLabel: 'Avatar',
      createTitle: 'Create user',
      createSubtitle: 'Add a new user to your application.',
      name: 'Name',
      email: 'Email',
      locale: 'Language',
      roles: 'Roles',
      rolesPlaceholder: 'Select roles…',
      rolesSearch: 'Search roles…',
      rolesEmpty: 'No roles found.',
      rolesError: 'Unable to load roles.',
      rolesRemove: 'Remove role',
      is_active: 'Active',
      isActiveHint: 'An inactive account is denied login.',
      newPassword: 'New password',
      confirmPassword: 'Confirm password',
      passwordEditHint:
        'Leave blank to keep the current password. The new password will be temporary: at their next sign-in the user will have to choose a new one.',
      save: 'Save',
      saving: 'Saving…',
      cancel: 'Cancel',
      created: 'User created successfully.',
      updated: 'User updated successfully.',
      deleted: 'User deleted successfully.',
      nameRequired: 'Name is required.',
      nameMax: 'Name must be at most 255 characters.',
      emailRequired: 'Email is required.',
      emailInvalid: 'Enter a valid email address.',
      passwordMinLength: 'Password must be at least 8 characters.',
      confirmPasswordRequired: 'Please confirm the password.',
      passwordsDontMatch: 'Passwords do not match.',
      genericError: 'Something went wrong. Please try again.',
      deleteError: 'Unable to delete the user. Please try again.',
      deleteForbidden: 'You cannot delete this user.',
      leaveConfirm: {
        title: 'Leave without saving?',
        description: 'The user has not been created yet: what you entered will be lost.',
        confirm: 'Leave without saving',
        cancel: 'Keep editing',
      },
      sections: {
        identity: { title: 'Personal details' },
        credentials: { title: 'Credentials & access' },
        contacts: { title: 'Contacts' },
        addresses: { title: 'Addresses' },
        ...usersFormEmploymentSections,
      },
      // The personal-data card fields/sections (spec 0008), read by the role
      // field-permissions matrix (`fieldPermissionLabel('users', 'personal_data.*')`).
      personal_data: personalDataFieldLabels,
      // Employment profile fields (spec 0015): Profile/Contract/Contract data tabs.
      employment: usersFormEmployment,
    },
  },
  personalData,
  geo: {
    country: 'Country',
    state: 'Region',
    province: 'Province',
    city: 'City',
    countryPlaceholder: 'Select a country',
    statePlaceholder: 'Select a region',
    provincePlaceholder: 'Select a province',
    cityPlaceholder: 'Select a city',
    empty: 'No options available',
    error: 'Failed to load options.',
    search: 'Search',
    noMatch: 'No matches found',
    retry: 'Retry',
    // Derived geo scope (spec 0027 D-2): the finest level that is filled in.
    scope: {
      country: 'National',
      state: 'Regional',
      province: 'Provincial',
      city: 'City',
    },
  },
  roles: {
    title: 'Roles',
    subtitle: 'Browse, filter and manage the roles and their permissions.',
    forbidden: "You don't have permission to view roles.",
    columns: {
      id: 'ID',
      name: 'Name',
      permissions: 'Permissions',
      users_count: 'Users',
      created_at: 'Created at',
    },
    detail: {
      title: 'Role details',
      subtitle: 'Details of the selected role.',
      loadError: 'Unable to load the role. Please try again.',
    },
    form: {
      newRole: 'New role',
      createTitle: 'Create role',
      createSubtitle: 'Add a new role and choose its permissions.',
      name: 'Name',
      permissions: 'Permissions',
      selectAll: 'Select all',
      selectAllGlobal: 'Select all permissions',
      noPermissions: 'No permissions are available to assign.',
      users: 'Members',
      usersPlaceholder: 'Select users…',
      usersSearch: 'Search users…',
      usersEmpty: 'No users found.',
      usersError: 'Unable to load users.',
      usersRemove: 'Remove member',
      save: 'Save',
      saving: 'Saving…',
      cancel: 'Cancel',
      created: 'Role created successfully.',
      updated: 'Role updated successfully.',
      deleted: 'Role deleted successfully.',
      nameRequired: 'Name is required.',
      nameMax: 'Name must be at most 255 characters.',
      genericError: 'Something went wrong. Please try again.',
      deleteError: 'Unable to delete the role. Please try again.',
      sections: {
        details: {
          title: 'Role details',
        },
        permissions: {
          title: 'Permissions',
        },
      },
      leaveConfirm: {
        title: 'Leave without saving?',
        description: 'The role has not been created yet: the data you entered will be lost.',
        confirm: 'Leave without saving',
        cancel: 'Keep editing',
      },
      advanced: 'Advanced configuration',
      advancedActions: 'Additional actions',
    },
    // Per-role field-permission matrix (spec 0006): a DB-driven restriction
    // within the code security ceiling, editable from the role form.
    fieldPermissions: {
      title: 'Field permissions',
      visible: 'Visible',
      editable: 'Editable',
      required: 'Required',
      empty: 'No fields are available to configure.',
      loadError: 'Unable to load the field catalogue. Please try again.',
      mandatory: 'Required to create the record — cannot be restricted by a role.',
    },
    // Two-panel permission explorer (spec 0076): area/module tree + module detail.
    permissionExplorer,
  },
  companies: { ...companies, stats: moduleStats.companies },
  companySites: { ...companySites, stats: moduleStats.companySites },
  settings,
  notifications,
  avatar: {
    chooseImage: 'Choose image',
    removeAvatar: 'Remove',
    uploading: 'Uploading…',
    invalidImage: 'Please choose a JPEG, PNG, GIF or WebP image.',
    imageTooLarge: 'The image must be at most 10 MB.',
    avatarUploadError: 'Unable to update the avatar. Please try again.',
  },
  auth: {
    signInTitle: 'Sign in',
    brandClaim: 'Your work, in one place.',
    brandSupport:
      'Quotes, work orders and commissions in a single flow, from the first talk to delivery.',
    showPassword: 'Show password',
    hidePassword: 'Hide password',
    signInSubtitle: 'Enter your credentials to access your account.',
    email: 'Email',
    password: 'Password',
    signIn: 'Sign in',
    signingIn: 'Signing in…',
    signOut: 'Sign out',
    account: 'Account',
    invalidCredentials: 'Invalid email or password.',
    genericError: 'Something went wrong. Please try again.',
    emailRequired: 'Email is required.',
    emailInvalid: 'Enter a valid email address.',
    passwordRequired: 'Password is required.',
    forgotPasswordLink: 'Forgot password?',
    forgotPasswordTitle: 'Reset your password',
    forgotPasswordSubtitle: "Enter your email and we'll send you a reset link.",
    sendResetLink: 'Send reset link',
    sending: 'Sending…',
    resetLinkSent: 'If an account exists for that email, a reset link has been sent.',
    backToSignIn: 'Back to sign in',
    resetPasswordTitle: 'Set a new password',
    resetPasswordSubtitle: 'Choose a new password for your account.',
    newPassword: 'New password',
    confirmPassword: 'Confirm password',
    resetPasswordSubmit: 'Reset password',
    resetting: 'Resetting…',
    passwordResetSuccess: 'Your password has been reset. You can now sign in.',
    passwordsDontMatch: 'Passwords do not match.',
    passwordMinLength: 'Password must be at least 8 characters.',
    resetLinkInvalid: 'This reset link is invalid or has expired. Request a new one.',
    tooManyRequests: 'Too many requests. Please wait a moment and try again.',
    // First access (spec 0177).
    welcomeTitle: 'Welcome to QNet, {{name}}!',
    welcomeText: 'To continue you must choose a new personal password.',
    firstAccessSave: 'Save password',
    firstAccessSaving: 'Saving…',
    firstAccessSaved: 'Password updated.',
  },
  // Metadata-driven authorization (spec 0004): shared strings used by `MetaField`
  // and any form consuming `useResourceMeta`/`ResourcePermissions`.
  authorization: {
    loadError: 'Unable to load permissions. Please try again.',
    fieldNotEditable: 'This field cannot be edited.',
    moreInfo: 'More information',
  },
  permissions,
  // Localized labels for backend domain enums (extracted to `en-enums.ts`).
  enums,
  businessFunctions,
  operationalSites: { ...operationalSites, stats: moduleStats.operationalSites },
  imports,
  activityLog,
  exports,
  exportRuns,
  identityDuplicates,
  referents: { ...referents, stats: moduleStats.referents },
  referentTypes,
  recordMerge,
  registries: { ...registries, stats: moduleStats.registries },
  attributes,
  customFields,
  productCategories: { ...productCategories, stats: moduleStats.productCategories },
  sectors,
  products: { ...products, stats: moduleStats.products },
  sources,
  vatRates,
  unitsOfMeasure,
  costTypes,
  chartOfAccounts,
  revenueTypes,
  ...hr,
  ...accounting,
  purchaseRequests,
  purchaseRequestLines,
  purchaseRequestPriorities,
  purchaseOrderStatuses,
  purchaseRequestLineStatuses,
  purchaseOrders,
  purchaseOrderForm,
  purchaseOrderActions,
  productTypologies,
  tags,
  projects: { ...projects, stats: moduleStats.projects },
  pipelineStatuses,
  campaigns: { ...campaigns, stats: moduleStats.campaigns },
  leadImports,
  leads: { ...leads, stats: moduleStats.leads },
  opportunities: { ...opportunities, stats: moduleStats.opportunities },
  productLines,
  quoteWorkflows,
  workOrderWorkflows,
  workflowStatuses,
  quotes: { ...quotes, withOpportunity: quotesWithOpportunity, stats: moduleStats.quotes },
  contractStatuses,
  quoteSystemStatuses,
  contracts,
  workOrders,
  tree,
  // Spec 0431: the generic create page of "Commesse di Progetto" (module namespace).
  projectWorkOrders: { forbidden: 'You are not allowed to create a project work order.' },
  outboundEmails,
  emailTemplates,
  documentBundles,
  documentChecklists,
  documentRequests,
  documentChecklistCategories,
  taskTemplates,
  tasks: { ...tasks, stats: moduleStats.tasks },
  taskStatuses,
  taskTypes,
  taskCategories,
  supportTopics,
  supportRequests,
  taskPriorities,
  taskImportances,
  timeEntries,
  commissionConfigurations,
  agentSalesReport,
  requestManagement,
  categoryTabs,
  requestStatisticsColumns,
  requestStatisticsFormatRules,
  enrolleeManagement,
  // Shared validation messages of the `attribute_values` dynamic map (spec
  // 0084): a neutral namespace reused by every context that collects it
  // (product/opportunity/quote) instead of one per domain.
  attributeValues: {
    validation: {
      required: 'This field is required.',
      enumInvalid: 'Select a valid option.',
    },
  },
  fieldChangeRequests,
  rewardTypes,
  rewardStatuses,
  workOrderPaymentStatuses,
  rewardedReferents,
  notes,
  richText,
  importRuns: { stats: moduleStats.importRuns },
  attachments,
  filePreview,
  impersonation,
  documentLayouts,
  dashboard,
  workOrderPage,
  workOrderPhaseChanges,
  help,
  apiIntegrations,
  apiClients,
  aiAssistant,
}

export type TranslationResources = typeof en

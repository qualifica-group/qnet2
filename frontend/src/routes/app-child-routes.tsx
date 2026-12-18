import type { RouteObject } from 'react-router-dom'
import { lazyRoute } from '@/routes/lazy-route'
import { AGENT_COMMISSION_ROUTES } from '@/routes/agent-commission-routes'
import { MANAGEMENT_CONTROL_ROUTES } from '@/routes/management-control-routes'
import { PURCHASING_ROUTES } from '@/routes/purchasing-routes'
import { HR_ROUTES } from '@/routes/hr-routes'
import { TASK_ROUTES } from '@/routes/task-routes'
import { devRoutes } from '@/routes/dev-routes'
import { buildModuleRoutes } from '@/features/modules/module-routes'
import ModuleDetailPage from '@/features/modules/module-detail-page'

const DashboardPage = lazyRoute(() => import('@/pages/dashboard-page'))
const NotificationsPage = lazyRoute(() => import('@/pages/notifications-page'))
const ExportsPage = lazyRoute(() => import('@/pages/exports-page'))
const AiAssistantPage = lazyRoute(() => import('@/pages/ai-assistant-page'))
const UsersPage = lazyRoute(() => import('@/pages/users-page'))
const RolesPage = lazyRoute(() => import('@/pages/roles-page'))
const CompaniesPage = lazyRoute(() => import('@/pages/companies-page'))
const CompanySitesPage = lazyRoute(() => import('@/pages/company-sites-page'))
const BusinessFunctionsPage = lazyRoute(() => import('@/pages/business-functions-page'))
const ReferentsPage = lazyRoute(() => import('@/pages/referents-page'))
const ReferentDetailPage = lazyRoute(() => import('@/pages/referent-detail-page'))
const ReferentFormPage = lazyRoute(() => import('@/pages/referent-form-page'))
const RegistriesPage = lazyRoute(() => import('@/pages/registries-page'))
const RegistryDetailPage = lazyRoute(() => import('@/pages/registry-detail-page'))
const RegistryFormPage = lazyRoute(() => import('@/pages/registry-form-page'))
const ReferentTypesPage = lazyRoute(() => import('@/pages/referent-types-page'))
const OperationalSitesPage = lazyRoute(() => import('@/pages/operational-sites-page'))
const AttributesPage = lazyRoute(() => import('@/pages/attributes-page'))
const CustomFieldsPage = lazyRoute(() => import('@/pages/custom-fields-page'))
const ProductCategoriesPage = lazyRoute(() => import('@/pages/product-categories-page'))
const SectorsPage = lazyRoute(() => import('@/pages/sectors-page'))
const ProductsPage = lazyRoute(() => import('@/pages/products-page'))
const ProductDetailPage = lazyRoute(() => import('@/pages/product-detail-page'))
const ProductFormPage = lazyRoute(() => import('@/pages/product-form-page'))
const SourcesPage = lazyRoute(() => import('@/pages/sources-page'))
const VatRatesPage = lazyRoute(() => import('@/pages/vat-rates-page'))
const UnitsOfMeasurePage = lazyRoute(() => import('@/pages/units-of-measure-page'))
const FinancialAccountsPage = lazyRoute(() => import('@/pages/financial-accounts-page'))
const TreasuryMovementsPage = lazyRoute(() => import('@/pages/treasury-movements-page'))
const AccountStatementsPage = lazyRoute(() => import('@/pages/account-statements-page'))
const TreasuryOverviewPage = lazyRoute(() => import('@/pages/treasury-overview-page'))
const ProformaRequestsPage = lazyRoute(() => import('@/pages/proforma-requests-page'))
const InvoicesPage = lazyRoute(() => import('@/pages/invoices-page'))
const ChartOfAccountsPage = lazyRoute(() => import('@/pages/chart-of-accounts-page'))
const InvoiceTagsPage = lazyRoute(() => import('@/pages/invoice-tags-page'))
const InvoiceInstallmentsPage = lazyRoute(() => import('@/pages/invoice-installments-page'))
const LedgerPage = lazyRoute(() => import('@/pages/ledger-page'))
const ProductTypologiesPage = lazyRoute(() => import('@/pages/product-typologies-page'))
const PaymentMethodsPage = lazyRoute(() => import('@/pages/payment-methods-page'))
const TagsPage = lazyRoute(() => import('@/pages/tags-page'))
const PipelineStatusesPage = lazyRoute(() => import('@/pages/pipeline-statuses-page'))
const ProjectsPage = lazyRoute(() => import('@/pages/projects-page'))
const CampaignsPage = lazyRoute(() => import('@/pages/campaigns-page'))
const LeadsPage = lazyRoute(() => import('@/pages/leads-page'))
const OpportunitiesPage = lazyRoute(() => import('@/pages/opportunities-page'))
const QuoteWorkflowsPage = lazyRoute(() => import('@/pages/quote-workflows-page'))
const WorkOrderWorkflowsPage = lazyRoute(() => import('@/pages/work-order-workflows-page'))
const QuotesPage = lazyRoute(() => import('@/pages/quotes-page'))
const AgentSalesReportPage = lazyRoute(() => import('@/pages/agent-sales-report-page'))
const ContractStatusesPage = lazyRoute(() => import('@/pages/contract-statuses-page'))
const QuoteSystemStatusesPage = lazyRoute(() => import('@/pages/quote-system-statuses-page'))
const ContractsPage = lazyRoute(() => import('@/pages/contracts-page'))
const WorkOrdersPage = lazyRoute(() => import('@/pages/work-orders-page'))
const ProjectWorkOrdersPage = lazyRoute(() => import('@/pages/project-work-orders-page'))
const TimeEntriesPage = lazyRoute(() => import('@/pages/time-entries-page'))
const TimeEntryNewPage = lazyRoute(() => import('@/pages/time-entry-new-page'))
const TimeEntryDetailPage = lazyRoute(() => import('@/pages/time-entry-detail-page'))
const CommissionConfigurationsPage = lazyRoute(() => import('@/pages/commission-configurations-page'))
const RequestManagementPage = lazyRoute(() => import('@/pages/request-management-page'))
const RequestStatisticsPage = lazyRoute(() => import('@/pages/request-statistics-page'))
const EnrolleeManagementPage = lazyRoute(() => import('@/pages/enrollee-management-page'))
const EnrolleeManagementDetailPage = lazyRoute(() => import('@/pages/enrollee-management-detail-page'))
const RewardTypesPage = lazyRoute(() => import('@/pages/reward-types-page'))
const RewardStatusesPage = lazyRoute(() => import('@/pages/reward-statuses-page'))
const WorkOrderPaymentStatusesPage = lazyRoute(
  () => import('@/pages/work-order-payment-statuses-page'),
)
const RewardedReferentsPage = lazyRoute(() => import('@/pages/rewarded-referents-page'))
const DocumentLayoutsPage = lazyRoute(() => import('@/pages/document-layouts-page'))
const EmailTemplatesPage = lazyRoute(() => import('@/pages/email-templates-page'))
const DocumentBundlesPage = lazyRoute(() => import('@/pages/document-bundles-page'))
const DocumentChecklistCategoriesPage = lazyRoute(() => import('@/pages/document-checklist-categories-page'))
const DocumentChecklistsPage = lazyRoute(() => import('@/pages/document-checklists-page'))
const RequestManagementDetailPage = lazyRoute(() => import('@/pages/request-management-detail-page'))
const LeadImportPage = lazyRoute(() => import('@/pages/lead-import-page'))
const LeadImportHistoryPage = lazyRoute(() => import('@/pages/lead-import-history-page'))
const LeadImportDetailPage = lazyRoute(() => import('@/pages/lead-import-detail-page'))
const SettingsPage = lazyRoute(() => import('@/pages/settings-page'))
const FieldChangeRequestsPage = lazyRoute(() => import('@/pages/field-change-requests-page'))

/**
 * Pages of the application shell. Mounted twice by `router.tsx`: unprefixed
 * (full view) and under `/app/:workspaceSlug` (spec 0317 D-7).
 */
export const APP_CHILD_ROUTES: RouteObject[] = [
  {
    path: 'dashboard',
    element: <DashboardPage />,
  },
  // No `<Can>` gate (spec 0150, D-1): every authenticated user browses
  // their own notifications, no Spatie permission exists for this
  // resource.
  {
    path: 'notifications',
    element: <NotificationsPage />,
  },
  // No `<Can>` gate (spec 0465, D-8): every signed-in user sees their own exports.
  {
    path: 'exports',
    element: <ExportsPage />,
  },
  {
    path: 'ai-assistant',
    element: <AiAssistantPage />,
  },
  {
    path: 'users',
    element: <UsersPage />,
  },
  {
    path: 'roles',
    element: <RolesPage />,
  },
  {
    path: 'companies',
    element: <CompaniesPage />,
  },
  {
    path: 'company-sites',
    element: <CompanySitesPage />,
  },
  {
    path: 'business-functions',
    element: <BusinessFunctionsPage />,
  },
  ...HR_ROUTES,
  {
    path: 'referents',
    element: <ReferentsPage />,
  },
  {
    path: 'referents/new',
    element: <ReferentFormPage />,
  },
  {
    path: 'referents/:id',
    element: <ReferentDetailPage />,
  },
  {
    path: 'registries',
    element: <RegistriesPage />,
  },
  {
    path: 'registries/new',
    element: <RegistryFormPage />,
  },
  {
    path: 'registries/:id',
    element: <RegistryDetailPage />,
  },
  {
    path: 'referent-types',
    element: <ReferentTypesPage />,
  },
  {
    path: 'operational-sites',
    element: <OperationalSitesPage />,
  },
  {
    path: 'attributes',
    element: <AttributesPage />,
  },
  {
    path: 'custom-fields',
    element: <CustomFieldsPage />,
  },
  {
    path: 'product-categories',
    element: <ProductCategoriesPage />,
  },
  {
    path: 'sectors',
    element: <SectorsPage />,
  },
  {
    path: 'products',
    element: <ProductsPage />,
  },
  {
    path: 'products/new',
    element: <ProductFormPage />,
  },
  {
    path: 'products/:id',
    element: <ProductDetailPage />,
  },
  {
    path: 'sources',
    element: <SourcesPage />,
  },
  {
    path: 'vat-rates',
    element: <VatRatesPage />,
  },
  {
    path: 'units-of-measure',
    element: <UnitsOfMeasurePage />,
  },
  {
    path: 'financial-accounts',
    element: <FinancialAccountsPage />,
  },
  {
    path: 'treasury-movements',
    element: <TreasuryMovementsPage />,
  },
  {
    path: 'account-statements',
    element: <AccountStatementsPage />,
  },
  {
    path: 'treasury-overview',
    element: <TreasuryOverviewPage />,
  },
  {
    path: 'proforma-requests',
    element: <ProformaRequestsPage />,
  },
  ...PURCHASING_ROUTES,
  ...AGENT_COMMISSION_ROUTES,
  {
    path: 'invoices',
    element: <InvoicesPage />,
  },
  {
    path: 'invoice-installments',
    element: <InvoiceInstallmentsPage />,
  },
  {
    path: 'ledger',
    element: <LedgerPage />,
  },
  ...MANAGEMENT_CONTROL_ROUTES,
  {
    path: 'chart-of-accounts',
    element: <ChartOfAccountsPage />,
  },
  {
    path: 'invoice-tags',
    element: <InvoiceTagsPage />,
  },
  {
    path: 'product-typologies',
    element: <ProductTypologiesPage />,
  },
  {
    path: 'payment-methods',
    element: <PaymentMethodsPage />,
  },
  {
    path: 'tags',
    element: <TagsPage />,
  },
  {
    path: 'pipeline-statuses',
    element: <PipelineStatusesPage />,
  },
  {
    path: 'projects',
    element: <ProjectsPage />,
  },
  {
    path: 'campaigns',
    element: <CampaignsPage />,
  },
  {
    path: 'leads',
    element: <LeadsPage />,
  },
  {
    path: 'opportunities',
    element: <OpportunitiesPage />,
  },
  {
    path: 'quote-workflows',
    element: <QuoteWorkflowsPage />,
  },
  {
    path: 'work-order-workflows',
    element: <WorkOrderWorkflowsPage />,
  },
  {
    path: 'quotes',
    element: <QuotesPage />,
  },
  {
    path: 'agent-sales-report',
    element: <AgentSalesReportPage />,
  },
  {
    path: 'contract-statuses',
    element: <ContractStatusesPage />,
  },
  {
    path: 'quote-system-statuses',
    element: <QuoteSystemStatusesPage />,
  },
  {
    path: 'contracts',
    element: <ContractsPage />,
  },
  // A contract is never created nor deleted by hand (spec 0072 D-6):
  // `contracts` sets `generateRoutes: false` on its `moduleDefinition`, so
  // `buildModuleRoutes()` below generates NO route for this domain.
  // Only the read-only detail route is added, by hand, mounting the
  // generic `ModuleDetailPage` directly (mirrors how `module-routes.tsx`
  // itself imports it, non-lazy, since it takes a `domain` prop).
  {
    path: 'contracts/:id',
    element: <ModuleDetailPage domain="contracts" />,
  },
  {
    path: 'work-orders',
    element: <WorkOrdersPage />,
  },
  {
    path: 'project-work-orders',
    element: <ProjectWorkOrdersPage />,
  },
  ...TASK_ROUTES,
  // Segnatempo (spec 0122, D-1): its own top-level item, not part of
  // the module registry — the dashboard shape (Periodo card, KPI/
  // Polso, day list, team view) breaks from the standard AG Grid +
  // `RecordCanvas` every other module follows, so all three routes
  // are declared by hand instead of via `buildModuleRoutes()`.
  {
    path: 'time-entries',
    element: <TimeEntriesPage />,
  },
  {
    path: 'time-entries/new',
    element: <TimeEntryNewPage />,
  },
  {
    path: 'time-entries/:id',
    element: <TimeEntryDetailPage />,
  },
  {
    path: 'commission-configurations',
    element: <CommissionConfigurationsPage />,
  },
  {
    path: 'reward-types',
    element: <RewardTypesPage />,
  },
  {
    path: 'reward-statuses',
    element: <RewardStatusesPage />,
  },
  {
    path: 'work-order-payment-statuses',
    element: <WorkOrderPaymentStatusesPage />,
  },
  {
    path: 'rewarded-referents',
    element: <RewardedReferentsPage />,
  },
  {
    path: 'document-layouts',
    element: <DocumentLayoutsPage />,
  },
  // Email templates / document bundles (spec 0175, D-14): supporting
  // CRUD tables the work order email composer consumes. Only the
  // list route is declared by hand; `new`/`:id`/`:id/edit` come from
  // the module registry (both `*-module.ts` export `moduleDefinition`,
  // AC-012).
  {
    path: 'email-templates',
    element: <EmailTemplatesPage />,
  },
  {
    path: 'document-bundles',
    element: <DocumentBundlesPage />,
  },
  {
    path: 'document-checklists',
    element: <DocumentChecklistsPage />,
  },
  {
    path: 'document-checklist-categories',
    element: <DocumentChecklistCategoriesPage />,
  },
  {
    path: 'request-management',
    element: <RequestManagementPage />,
  },
  // Statistics left the request tables for their own module (spec 0185).
  {
    path: 'request-statistics',
    element: <RequestStatisticsPage />,
  },
  // `request-management` no longer sets `generateRoutes: false` (spec
  // 0057 D-6: the module now has a real `/new` create form), so
  // `buildModuleRoutes()` below ALSO generates a generic `:id` route
  // for this domain. This manual declaration is kept and stays FIRST
  // in the array on purpose: react-router ranks equal-specificity
  // static routes by declaration order, so this bespoke page (no
  // `bg-card` frame around the panel's own background, no dead-end
  // "Edit" button — see its own comment) always wins the match and the
  // generic `ModuleDetailPage` entry for the same path is never
  // reached. `:id/edit`/`:id/duplicate`/`new` are NOT declared here:
  // those three are genuinely new and come from the generated set.
  {
    path: 'request-management/:id',
    element: <RequestManagementDetailPage />,
  },
  // Gestione Iscritti (spec 0130 D-8): no creation surface at all, so
  // `enrollee-management`'s `moduleDefinition` sets `generateRoutes: false`
  // and BOTH the list and the `:id` detail are declared here by hand —
  // no generated `new`/`:id/edit`/`:id/duplicate` exist for this
  // domain. Same bespoke detail page reasons as `request-management`
  // above (own page background, no dead-end "Edit").
  {
    path: 'enrollee-management',
    element: <EnrolleeManagementPage />,
  },
  {
    path: 'enrollee-management/:id',
    element: <EnrolleeManagementDetailPage />,
  },
  // A field change request is never created/edited through a route
  // (spec 0078, D-2: the generic proposal dialog is the only entry
  // point), so `field-change-requests` sets `generateRoutes: false`
  // on its `moduleDefinition`, same as `contracts` above: only the list
  // and the read-only `:id` detail (reached from the notification
  // bell's `action_url`, F-8) are wired here by hand.
  {
    path: 'field-change-requests',
    element: <FieldChangeRequestsPage />,
  },
  {
    path: 'field-change-requests/:id',
    element: <ModuleDetailPage domain="field-change-requests" />,
  },
  // Deep-link routes (`new`/`:id`/`:id/edit`) of every registered
  // module — projects/campaigns/leads/opportunities in Wave 0 — are
  // generated from the single module registry (spec 0042, AC-012/
  // AC-022), not declared by hand here.
  ...buildModuleRoutes(),
  {
    path: 'imports',
    element: <LeadImportHistoryPage />,
  },
  {
    path: 'imports/new',
    element: <LeadImportPage />,
  },
  {
    path: 'imports/:runId',
    element: <LeadImportDetailPage />,
  },
  ...devRoutes,
  {
    path: 'settings',
    element: <SettingsPage />,
  },
]

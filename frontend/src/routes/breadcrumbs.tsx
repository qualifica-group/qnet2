import { Fragment } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb'
import { useNavigation } from '@/features/navigation/use-navigation'
import { useActiveWorkspaceSlug } from '@/features/workspaces/use-active-workspace-slug'
import { useWorkspaceName } from '@/features/workspaces/use-workspace-name'
import { useWorkspaceNav } from '@/features/workspaces/use-workspace-nav'
import { workspacePath } from '@/features/workspaces/workspace-path'
import { resolveIcon } from '@/features/navigation/icon-map'
import { useBreadcrumbTitles } from '@/routes/breadcrumb-title'
import type { NavigationItem } from '@/features/navigation/types'

/**
 * Maps a URL path segment to an i18n label key. Segments not listed here fall
 * back to a humanized version of the segment itself, so the breadcrumb never
 * breaks when a new route is added.
 */
const SEGMENT_LABELS: Record<string, string> = {
  dashboard: 'navigation.dashboard',
  notifications: 'navigation.notifications',
  exports: 'navigation.exports',
  users: 'navigation.users',
  roles: 'navigation.roles',
  companies: 'navigation.companies',
  'company-sites': 'navigation.companySites',
  'business-functions': 'navigation.businessFunctions',
  referents: 'navigation.referents',
  'referent-types': 'navigation.referentTypes',
  registries: 'navigation.registries',
  'operational-sites': 'navigation.operationalSites',
  attributes: 'navigation.attributes',
  new: 'common.new',
  edit: 'common.edit',
  'custom-fields': 'navigation.customFields',
  'product-categories': 'navigation.productCategories',
  sectors: 'navigation.sectors',
  products: 'navigation.products',
  'vat-rates': 'navigation.vatRates',
  'units-of-measure': 'navigation.unitsOfMeasure',
  'financial-accounts': 'navigation.financialAccounts',
  'treasury-movements': 'navigation.treasuryMovements',
  'account-statements': 'navigation.accountStatements',
  'treasury-overview': 'navigation.treasuryOverview',
  'proforma-requests': 'navigation.proformaRequests',
  'purchase-requests': 'navigation.purchaseRequests',
  'purchase-request-lines': 'navigation.purchaseRequestLines',
  'purchase-orders': 'navigation.purchaseOrders',
  'cost-types': 'navigation.costTypes',
  'job-roles': 'navigation.jobRoles',
  'job-activities': 'navigation.jobActivities',
  'org-chart': 'navigation.orgChart',
  absences: 'navigation.absences',
  'absence-types': 'navigation.absenceTypes',
  'company-closures': 'navigation.companyClosures',
  'contract-types': 'navigation.contractTypes',
  'staff-trainings': 'navigation.staffTrainings',
  'staff-courses': 'navigation.staffCourses',
  'user-skills': 'navigation.userSkills',
  skills: 'navigation.skills',
  stock: 'navigation.stock',
  'purchase-request-priorities': 'navigation.purchaseRequestPriorities',
  'purchase-order-statuses': 'navigation.purchaseOrderStatuses',
  'purchase-request-line-statuses': 'navigation.purchaseRequestLineStatuses',
  'invoice-tags': 'navigation.invoiceTags',
  'chart-of-accounts': 'navigation.chartOfAccounts',
  invoices: 'navigation.invoices',
  'invoice-installments': 'navigation.invoiceInstallments',
  ledger: 'navigation.ledger',
  'management-control': 'navigation.managementControl',
  'income-statement': 'navigation.incomeStatement',
  exposure: 'navigation.exposure',
  'cash-flow': 'navigation.cashFlow',
  trend: 'navigation.trend',
  billing: 'navigation.billing',
  accounts: 'navigation.accounts',
  agents: 'navigation.agents',
  'payroll-costs': 'navigation.payrollCosts',
  'purchase-invoices': 'navigation.purchaseInvoices',
  'purchase-invoice-installments': 'navigation.purchaseInvoiceInstallments',
  'agent-fiscal-profiles': 'navigation.agentFiscalProfiles',
  'commission-accruals': 'navigation.commissionAccruals',
  'commission-settlement-runs': 'navigation.commissionSettlementRuns',
  'commission-settlements': 'navigation.commissionSettlements',
  'enasarco-parameters': 'navigation.enasarcoParameters',
  'product-typologies': 'navigation.productTypologies',
  'payment-methods': 'navigation.paymentMethods',
  sources: 'navigation.sources',
  tags: 'navigation.tags',
  projects: 'navigation.projects',
  campaigns: 'navigation.campaigns',
  leads: 'navigation.leads',
  opportunities: 'navigation.opportunities',
  'quote-workflows': 'navigation.quoteWorkflows',
  'work-order-workflows': 'navigation.workOrderWorkflows',
  quotes: 'navigation.quotes',
  'contract-statuses': 'navigation.contractStatuses',
  'quote-system-statuses': 'navigation.quoteSystemStatuses',
  contracts: 'navigation.contracts',
  'work-orders': 'navigation.workOrders',
  'project-work-orders': 'navigation.projectWorkOrders',
  tasks: 'navigation.tasks',
  'task-statuses': 'navigation.taskStatuses',
  'task-types': 'navigation.taskTypes',
  'task-categories': 'navigation.taskCategories',
  'support-topics': 'navigation.supportTopics',
  'task-priorities': 'navigation.taskPriorities',
  'task-importances': 'navigation.taskImportances',
  'task-templates': 'navigation.taskTemplates',
  'time-entries': 'navigation.timeEntries',
  'commission-configurations': 'navigation.commissionConfigurations',
  'request-management': 'navigation.requestManagement',
  'enrollee-management': 'navigation.enrolleeManagement',
  'request-statistics': 'navigation.requestStatistics',
  'agent-sales-report': 'navigation.agentSalesReport',
  'reward-types': 'navigation.rewardTypes',
  'reward-statuses': 'navigation.rewardStatuses',
  'work-order-payment-statuses': 'navigation.workOrderPaymentStatuses',
  'rewarded-referents': 'navigation.rewardedReferents',
  'document-layouts': 'navigation.documentLayouts',
  'email-templates': 'navigation.emailTemplates',
  'document-bundles': 'navigation.documentBundles',
  'document-checklists': 'navigation.documentChecklists',
  'document-checklist-categories': 'navigation.documentChecklistCategories',
  imports: 'navigation.imports',
  'pipeline-statuses': 'navigation.pipelineStatuses',
  'field-change-requests': 'navigation.fieldChangeRequests',
  // Namespaced key (`ns:key`): the migrations module registers its own
  // i18next namespace instead of merging into `en.ts`/`it.ts` (see
  // `features/migrations/i18n.ts`).
  migrations: 'migrations:nav.label',
  formalab: 'formalab:nav.label',
  dev: 'navigation.develop',
  'system-health': 'navigation.systemHealth',
  'system-settings': 'navigation.systemSettings',
  'ai-assistant-settings': 'navigation.aiAssistantSettings',
  'ai-assistant-costs': 'navigation.aiAssistantCosts',
  'ai-assistant-restrictions': 'navigation.aiAssistantRestrictions',
  'ai-assistant-spend-limits': 'navigation.aiAssistantSpendLimits',
  'api-clients': 'navigation.apiIntegrations',
  'api-docs': 'navigation.apiDocs',
  workspaces: 'navigation.workspaces',
  settings: 'navigation.settings',
  login: 'auth.signInTitle',
  'forgot-password': 'auth.forgotPasswordTitle',
  'reset-password': 'auth.resetPasswordTitle',
}

/**
 * Full-path overrides (unprefixed path => i18n key) for segments whose name is
 * ambiguous on its own, e.g. `classes` under an integration page.
 */
const PATH_LABELS: Record<string, string> = {
  '/dev/formalab/classes': 'formalab:nav.classes',
}

function humanize(segment: string): string {
  return segment
    .replace(/-/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase())
}

/** Depth-first lookup of the navigation node whose route matches `route`. */
function findNavItemByRoute(
  items: NavigationItem[],
  route: string,
): NavigationItem | null {
  for (const item of items) {
    if (item.route === route) {
      return item
    }
    const nested = findNavItemByRoute(item.children, route)
    if (nested) {
      return nested
    }
  }
  return null
}

interface Crumb {
  label: string
  /** Link target, with the app prefix when inside an app. */
  href: string
  /** Unprefixed path: the key pages register their entity title under, and the menu route it matches. */
  path: string
}

/**
 * Crumbs of the current URL. A label registered through `useBreadcrumbTitle`
 * (an entity name, for `/registries/12`) wins over the segment itself, which
 * would otherwise show the raw id.
 */
function useCrumbs(): Crumb[] {
  const { t, i18n } = useTranslation()
  const { slug, link, pathname } = useWorkspaceNav()
  const titles = useBreadcrumbTitles()

  // Pages resolve exactly as without the app prefix (spec 0317 D-7).
  const segments = pathname.split('/').filter(Boolean)

  return segments.map((segment, index) => {
    const path = '/' + segments.slice(0, index + 1).join('/')
    const key = PATH_LABELS[path] ?? SEGMENT_LABELS[segment]
    const label = key && i18n.exists(key) ? t(key) : humanize(segment)
    return { label: titles[path] ?? label, href: slug ? link(path) : path, path }
  })
}

/**
 * Plain page title for the current route (the last URL segment), rendered in
 * the top app bar. This is a heading, NOT a breadcrumb.
 */
export function AppPageTitle({ className }: { className?: string }) {
  const crumbs = useCrumbs()
  const label = crumbs[crumbs.length - 1]?.label

  if (!label) {
    return null
  }

  return <h1 className={className ?? 'text-base font-semibold'}>{label}</h1>
}

/**
 * Breadcrumb derived directly from the current URL (no router `handle` /
 * `useMatches` dependency). For `/users` it renders a single "Utenti" crumb;
 * for nested paths it renders the full hierarchy.
 */
export function AppBreadcrumbs() {
  const navigation = useNavigation()
  const crumbs = useCrumbs()
  const workspaceSlug = useActiveWorkspaceSlug()

  if (crumbs.length === 0 && !workspaceSlug) {
    return null
  }

  // The module icon is the one the sidebar uses for the top-level crumb: match
  // its route against the backend-driven navigation tree.
  const moduleItem =
    navigation.data && crumbs.length > 0
      ? findNavItemByRoute(navigation.data, crumbs[0].path)
      : null
  const ModuleIcon = moduleItem?.icon ? resolveIcon(moduleItem.icon) : null

  return (
    <Breadcrumb>
      <BreadcrumbList>
        {workspaceSlug ? (
          <WorkspaceCrumb slug={workspaceSlug} isLast={crumbs.length === 0} />
        ) : null}
        {crumbs.map((crumb, index) => {
          const isLast = index === crumbs.length - 1
          const icon =
            index === 0 && ModuleIcon ? (
              <ModuleIcon className="size-4 shrink-0" aria-hidden />
            ) : null

          return (
            <Fragment key={crumb.path}>
              <BreadcrumbItem>
                {isLast ? (
                  <BreadcrumbPage className="flex items-center gap-1.5">
                    {icon}
                    {crumb.label}
                  </BreadcrumbPage>
                ) : (
                  <BreadcrumbLink asChild>
                    <Link to={crumb.href} className="flex items-center gap-1.5">
                      {icon}
                      {crumb.label}
                    </Link>
                  </BreadcrumbLink>
                )}
              </BreadcrumbItem>
              {!isLast ? <BreadcrumbSeparator /> : null}
            </Fragment>
          )
        })}
      </BreadcrumbList>
    </Breadcrumb>
  )
}

/** First crumb inside an app: its name, linking to the app home (spec 0317 D-7). */
function WorkspaceCrumb({ slug, isLast }: { slug: string; isLast: boolean }) {
  const name = useWorkspaceName(slug)

  return (
    <>
      <BreadcrumbItem>
        {isLast ? (
          <BreadcrumbPage>{name}</BreadcrumbPage>
        ) : (
          <BreadcrumbLink asChild>
            <Link to={workspacePath(slug, '')}>{name}</Link>
          </BreadcrumbLink>
        )}
      </BreadcrumbItem>
      {!isLast ? <BreadcrumbSeparator /> : null}
    </>
  )
}

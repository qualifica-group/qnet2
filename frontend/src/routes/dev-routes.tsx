import { Navigate, type RouteObject } from 'react-router-dom'
import { RedirectKeepingLocation } from '@/routes/redirect-keeping-location'
import { lazyRoute } from '@/routes/lazy-route'
import { MigrationRouteGuard } from '@/features/migrations/migration-route-guard'
import { MigrationsSwitchGuard } from '@/features/migrations/migrations-switch-guard'
import { integrationDevRoutes } from '@/integrations'

const MigrationsPage = lazyRoute(() => import('@/features/migrations/migrations-page'))
const SystemHealthPage = lazyRoute(() => import('@/features/system-health/system-health-page'))
const AiAssistantSettingsPage = lazyRoute(
  () => import('@/features/ai-assistant-settings/ai-assistant-settings-page'),
)
const AiAssistantCostsPage = lazyRoute(
  () => import('@/features/ai-assistant-costs/ai-assistant-costs-page'),
)
const AiAssistantRestrictionsPage = lazyRoute(
  () => import('@/features/ai-assistant-restrictions/ai-assistant-restrictions-page'),
)
const AiAssistantSpendLimitsPage = lazyRoute(
  () => import('@/features/ai-assistant-spend-limits/ai-assistant-spend-limits-page'),
)
const SystemSettingsPage = lazyRoute(() => import('@/features/system-settings/system-settings-page'))
const ApiIntegrationsPage = lazyRoute(
  () => import('@/features/api-integrations/api-integrations-page'),
)
const WorkspacesPage = lazyRoute(() => import('@/features/workspaces/workspaces-page'))
const RequestImportPage = lazyRoute(() => import('@/pages/request-import-page'))
const ApiDocsPage = lazyRoute(() => import('@/features/api-integrations/api-docs-page'))

/** Routes of the "Develop" menu section, plus redirects from their former URLs. */
export const devRoutes: RouteObject[] = [
  {
    // Breadcrumb target of `/dev/*`: `/dev` has no page of its own.
    path: 'dev',
    element: <Navigate to="/dev/api-docs" replace />,
  },
  {
    element: <MigrationRouteGuard />,
    children: [
      {
        element: <MigrationsSwitchGuard />,
        children: [{ path: 'dev/migrations', element: <MigrationsPage /> }],
      },
      { path: 'dev/system-health', element: <SystemHealthPage /> },
      { path: 'dev/system-settings', element: <SystemSettingsPage /> },
      { path: 'dev/workspaces', element: <WorkspacesPage /> },
      { path: 'dev/ai-assistant-settings', element: <AiAssistantSettingsPage /> },
      { path: 'dev/ai-assistant-costs', element: <AiAssistantCostsPage /> },
      { path: 'dev/ai-assistant-restrictions', element: <AiAssistantRestrictionsPage /> },
      { path: 'dev/ai-assistant-spend-limits', element: <AiAssistantSpendLimitsPage /> },
      ...integrationDevRoutes,
    ],
  },
  { path: 'dev/api-clients', element: <ApiIntegrationsPage /> },
  { path: 'dev/api-docs', element: <ApiDocsPage /> },
  { path: 'dev/request-imports', element: <RequestImportPage /> },
  { path: 'migrations/*', element: <RedirectKeepingLocation to="/dev/migrations" /> },
  { path: 'admin/system-health', element: <RedirectKeepingLocation to="/dev/system-health" /> },
  { path: 'admin/api-integrations', element: <RedirectKeepingLocation to="/dev/api-clients" /> },
]

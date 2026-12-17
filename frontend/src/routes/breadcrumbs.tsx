import { Fragment } from 'react'
import { Link } from 'react-router-dom'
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
import { workspacePath } from '@/features/workspaces/workspace-path'
import { resolveIcon } from '@/features/navigation/icon-map'
import { useCrumbs, usePageTitle } from '@/routes/use-crumbs'
import type { NavigationItem } from '@/features/navigation/types'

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

/**
 * Plain page title for the current route (the last URL segment), rendered in
 * the top app bar. This is a heading, NOT a breadcrumb.
 */
export function AppPageTitle({ className }: { className?: string }) {
  const label = usePageTitle()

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

import { useQuery } from '@tanstack/react-query'
import { fetchNavigation } from '@/features/navigation/api'
import { useAuth } from '@/features/auth/use-auth'
import { useActiveWorkspaceSlug } from '@/features/workspaces/use-active-workspace-slug'
import type { NavigationItem } from '@/features/navigation/types'

export const navigationKeys = {
  /** Prefix matching every variant: invalidate this after a workspace change. */
  all: ['navigation'] as const,
  workspace: (slug: string | null) => ['navigation', slug] as const,
}

/**
 * The menu the sidebar has loaded, read without loading it (spec 0439: a page
 * titling itself after its menu entry); `undefined` until the sidebar has it.
 */
export function useLoadedNavigation(): NavigationItem[] | undefined {
  const slug = useActiveWorkspaceSlug()

  return useQuery({
    queryKey: navigationKeys.workspace(slug),
    queryFn: () => fetchNavigation(slug),
    enabled: false,
  }).data
}

/** Menu of the app in the URL (spec 0317), or the full menu outside any app. */
export function useNavigation() {
  const { isAuthenticated } = useAuth()
  const slug = useActiveWorkspaceSlug()

  return useQuery({
    queryKey: navigationKeys.workspace(slug),
    queryFn: () => fetchNavigation(slug),
    enabled: isAuthenticated,
    staleTime: 5 * 60 * 1000,
  })
}

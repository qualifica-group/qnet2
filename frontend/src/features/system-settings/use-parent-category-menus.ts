import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { navigationKeys } from '@/features/navigation/use-navigation'
import { fetchParentCategoryMenus, saveParentCategoryMenu } from '@/features/system-settings/api'
import { systemSettingsKeys } from '@/features/system-settings/query-keys'
import type { ParentCategoryMenu, ParentCategoryMenuEntryPayload } from '@/features/system-settings/types'

/** The list menus and their parent category entries (spec 0440). */
export function useParentCategoryMenus() {
  return useQuery<ParentCategoryMenu[]>({
    queryKey: systemSettingsKeys.parentCategoryMenus(),
    queryFn: fetchParentCategoryMenus,
  })
}

/**
 * Saves one menu's entries: the saved menu replaces its copy in the cache, and
 * the sidebar menu is re-read so the new entries show at once.
 */
export function useSaveParentCategoryMenu() {
  const { t } = useTranslation('systemSettings')
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ module, entries }: { module: string; entries: ParentCategoryMenuEntryPayload[] }) =>
      saveParentCategoryMenu(module, entries),
    onSuccess: (saved) => {
      queryClient.setQueryData<ParentCategoryMenu[]>(systemSettingsKeys.parentCategoryMenus(), (menus) =>
        menus?.map((menu) => (menu.module === saved.module ? saved : menu)),
      )
      void queryClient.invalidateQueries({ queryKey: navigationKeys.all })
      toast.success(t('menus.saved'))
    },
    onError: () => {
      toast.error(t('menus.saveError'))
    },
  })
}

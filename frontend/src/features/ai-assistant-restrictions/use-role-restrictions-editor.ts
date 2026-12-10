import { useCallback, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useRoleRestrictions, useSaveRoleRestrictions } from '@/features/ai-assistant-restrictions/hooks'
import { sameActions, withAction } from '@/features/ai-assistant-restrictions/restriction-logic'
import type { AiAction, RoleRestrictions } from '@/features/ai-assistant-restrictions/types'

const NO_ROLES: RoleRestrictions[] = []

export interface RoleRow {
  role: RoleRestrictions
  /** What the role forbids as the person sees it now: the unsaved edit, else the saved list. */
  explicit: AiAction[]
}

/** The "Groups" tab state: the roles as saved, the unsaved edits of the rows touched, and the save of those rows only. */
export function useRoleRestrictionsEditor() {
  const { t } = useTranslation('aiAssistantRestrictions')
  const query = useRoleRestrictions()
  const save = useSaveRoleRestrictions()
  const [drafts, setDrafts] = useState<Record<number, AiAction[]>>({})

  const roles = query.data?.items ?? NO_ROLES
  const rows = useMemo<RoleRow[]>(() => roles.map((role) => ({ role, explicit: drafts[role.id] ?? role.forbidden })), [roles, drafts])

  // Stable, as the columns of the grid depend on it: new columns at each render would take the focus away from the box
  const toggle = useCallback((id: number, action: AiAction, forbidden: boolean) => {
    const role = roles.find((candidate) => candidate.id === id)
    if (!role) return
    setDrafts((current) => {
      const next = withAction(current[id] ?? role.forbidden, action, forbidden)
      const rest = { ...current }
      delete rest[id]
      return sameActions(next, role.forbidden) ? rest : { ...rest, [id]: next }
    })
  }, [roles])

  function submit() {
    const items = Object.entries(drafts).map(([id, forbidden]) => ({ id: Number(id), forbidden }))
    save.mutate(
      { items },
      {
        onSuccess: () => {
          setDrafts({})
          toast.success(t('saved'))
        },
        onError: () => toast.error(t('saveError')),
      },
    )
  }

  return {
    rows,
    toggle,
    submit,
    isDirty: Object.keys(drafts).length > 0,
    isPending: save.isPending,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

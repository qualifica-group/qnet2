import { useCallback, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useRoleRestrictions, useSaveRoleRestrictions } from '@/features/ai-assistant-restrictions/hooks'
import { sameActions, withAction, withoutSaved } from '@/features/ai-assistant-restrictions/restriction-logic'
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
    setDrafts((current) => ({ ...current, [id]: withAction(current[id] ?? role.forbidden, action, forbidden) }))
  }, [roles])

  // Compared here and not while editing: an edit undone during a save is an edit again once the save answers.
  // Only the roles still listed: an edit of a role deleted in the meantime is not sent.
  const edited = roles.filter((role) => drafts[role.id] !== undefined && !sameActions(drafts[role.id], role.forbidden))

  function submit() {
    const items = edited.map((role) => ({ id: role.id, forbidden: drafts[role.id] }))
    save.mutate(
      { items },
      {
        onSuccess: () => {
          setDrafts((current) => withoutSaved(current, drafts))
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
    isDirty: edited.length > 0,
    isPending: save.isPending,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

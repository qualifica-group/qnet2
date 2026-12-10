import { useCallback, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useSaveUserRestrictions, useUserRestrictions } from '@/features/ai-assistant-restrictions/hooks'
import { NO_OVERRIDES, overridesOf, sameOverrides, userAction, withoutSaved } from '@/features/ai-assistant-restrictions/restriction-logic'
import type { AiAction, UserOverrides, UserRestrictions } from '@/features/ai-assistant-restrictions/types'

const NO_USERS: UserRestrictions[] = []

export interface UserRow {
  user: UserRestrictions
  /** The person's own settings as the person sees them now: the unsaved edit, else the saved ones. */
  overrides: UserOverrides
}

/** The "People" tab state: the people as saved, the unsaved edits of the rows touched, and the save of those rows only. */
export function useUserRestrictionsEditor() {
  const { t } = useTranslation('aiAssistantRestrictions')
  const query = useUserRestrictions()
  const save = useSaveUserRestrictions()
  const [drafts, setDrafts] = useState<Record<number, UserOverrides>>({})

  const users = query.data?.items ?? NO_USERS
  const rows = useMemo<UserRow[]>(() => users.map((user) => ({ user, overrides: drafts[user.id] ?? overridesOf(user) })), [users, drafts])

  // Stable, as the columns of the grid depend on them: new columns at each render would take the focus away from the box
  const edit = useCallback((id: number, change: (current: UserOverrides, user: UserRestrictions) => UserOverrides) => {
    const user = users.find((candidate) => candidate.id === id)
    if (!user) return
    setDrafts((current) => ({ ...current, [id]: change(current[id] ?? overridesOf(user), user) }))
  }, [users])

  /** A click gives the person an own setting opposite to what the box shows. */
  const toggle = useCallback((id: number, action: AiAction) => {
    edit(id, (current, user) => ({ ...current, [action]: !userAction(user, current, action).checked }))
  }, [edit])

  const backToGroup = useCallback((id: number) => edit(id, () => NO_OVERRIDES), [edit])

  // Compared here and not while editing: an edit undone during a save is an edit again once the save answers.
  // Only the people still listed: an edit of a person disabled in the meantime is not sent.
  const edited = users.filter((user) => drafts[user.id] !== undefined && !sameOverrides(drafts[user.id], overridesOf(user)))

  function submit() {
    const items = edited.map((user) => ({ id: user.id, overrides: drafts[user.id] }))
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
    backToGroup,
    submit,
    isDirty: edited.length > 0,
    isPending: save.isPending,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

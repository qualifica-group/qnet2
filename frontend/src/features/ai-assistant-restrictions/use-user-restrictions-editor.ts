import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useSaveUserRestrictions, useUserRestrictions } from '@/features/ai-assistant-restrictions/hooks'
import { NO_OVERRIDES, overridesOf, sameOverrides, userAction } from '@/features/ai-assistant-restrictions/restriction-logic'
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
  const rows: UserRow[] = users.map((user) => ({ user, overrides: drafts[user.id] ?? overridesOf(user) }))

  function edit(id: number, change: (current: UserOverrides, user: UserRestrictions) => UserOverrides) {
    const user = users.find((candidate) => candidate.id === id)
    if (!user) return
    setDrafts((current) => {
      const next = change(current[id] ?? overridesOf(user), user)
      const rest = { ...current }
      delete rest[id]
      return sameOverrides(next, overridesOf(user)) ? rest : { ...rest, [id]: next }
    })
  }

  /** A click gives the person an own setting opposite to what the box shows. */
  function toggle(id: number, action: AiAction) {
    edit(id, (current, user) => ({ ...current, [action]: !userAction(user, current, action).checked }))
  }

  function backToGroup(id: number) {
    edit(id, () => NO_OVERRIDES)
  }

  function submit() {
    const items = Object.entries(drafts).map(([id, overrides]) => ({ id: Number(id), overrides }))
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
    backToGroup,
    submit,
    isDirty: Object.keys(drafts).length > 0,
    isPending: save.isPending,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

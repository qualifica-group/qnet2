import type { TFunction } from 'i18next'
import { toast } from 'sonner'

/** What a save leaves of a draft: nothing when it is what was sent, the text when more was typed meanwhile. */
export const unsent = <T>(current: T | undefined, sent: T | undefined): T | undefined => (current === sent ? undefined : current)

/** Callbacks of a save of the editors: `onSaved` clears the drafts sent, then the outcome is told. `t` is bound to `aiAssistantSpendLimits`. */
export const saveCallbacks = (t: TFunction, onSaved: () => void) => ({
  onSuccess: () => {
    onSaved()
    toast.success(t('saved'))
  },
  onError: () => toast.error(t('saveError')),
})

/** Callbacks of a reset of one row, which never touches the drafts. */
export const resetCallbacks = (t: TFunction) => ({
  onSuccess: () => toast.success(t('reset.done')),
  onError: () => toast.error(t('reset.error')),
})

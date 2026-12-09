import { useState } from 'react'
import type { ForSelectItem } from '@/features/for-select/types'
import type { FilterViewRecipient, FilterViewVisibility } from '@/features/table/types'

/** What a saved filter already has, to start editing from (rule builder). */
interface SharingSource {
  visibility: FilterViewVisibility
  recipients: FilterViewRecipient[]
}

const NO_RECIPIENTS: ForSelectItem[] = []

/**
 * Visibility + recipients of a filter being saved (spec 0455), shared by the
 * tables' save panel, the custom filter builder and the statistics' saved
 * filters. `isComplete` is false while "Persone" has nobody chosen; `payload`
 * is the request fragment, `recipient_ids` sent only for `users` (D-6).
 */
export function useFilterViewSharing() {
  const [visibility, setVisibility] = useState<FilterViewVisibility>('private')
  const [recipientIds, setRecipientIds] = useState<number[]>([])
  // Labels of an edited view's recipients, so their badges render before any search.
  const [knownRecipients, setKnownRecipients] = useState<ForSelectItem[]>(NO_RECIPIENTS)

  const reset = (source?: SharingSource | null) => {
    setVisibility(source?.visibility ?? 'private')
    setRecipientIds(source?.recipients.map((recipient) => recipient.id) ?? [])
    setKnownRecipients(
      source?.recipients.map((recipient) => ({ id: recipient.id, label: recipient.name })) ?? NO_RECIPIENTS,
    )
  }

  const isUsers = visibility === 'users'

  return {
    visibility,
    setVisibility,
    recipientIds,
    setRecipientIds,
    knownRecipients,
    reset,
    isComplete: !isUsers || recipientIds.length > 0,
    payload: isUsers ? { visibility, recipient_ids: recipientIds } : { visibility },
  }
}

export type FilterViewSharing = ReturnType<typeof useFilterViewSharing>

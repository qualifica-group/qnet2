import { useContext, useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AsyncPaginatedMultiSelect } from '@/components/ui/async-paginated-multi-select'
import { cn } from '@/lib/utils'
import { AuthContext } from '@/features/auth/auth-context'
import { USERS_FOR_SELECT_RESOURCE } from '@/features/users/for-select-api'
import {
  FILTER_VIEW_VISIBILITY_ICONS,
  FILTER_VIEW_VISIBILITY_LABEL_KEYS,
} from '@/features/table/filter-view-visibility'
import type { FilterViewSharing } from '@/features/table/use-filter-view-sharing'
import type { FilterViewVisibility } from '@/features/table/types'

const VISIBILITY_OPTIONS: FilterViewVisibility[] = ['private', 'shared', 'users']

interface VisibilityOptionProps {
  value: FilterViewVisibility
  active: boolean
  onSelect: (value: FilterViewVisibility) => void
}

/** One segment of the private/everyone/people segmented control. */
function VisibilityOption({ value, active, onSelect }: VisibilityOptionProps) {
  const { t } = useTranslation()
  const Icon = FILTER_VIEW_VISIBILITY_ICONS[value]

  return (
    <button
      type="button"
      aria-pressed={active}
      onClick={() => onSelect(value)}
      className={cn(
        'flex min-w-0 items-center justify-center gap-1.5 rounded-[5px] px-2 py-1 text-xs font-medium transition-colors',
        active
          ? 'bg-background text-foreground shadow-sm'
          : 'text-muted-foreground hover:text-foreground',
      )}
    >
      <Icon aria-hidden="true" className="size-3.5 shrink-0" />
      <span className="truncate">{t(FILTER_VIEW_VISIBILITY_LABEL_KEYS[value])}</span>
    </button>
  )
}

interface FilterViewVisibilityPickerProps {
  sharing: FilterViewSharing
  /** Spec 0158 D-3: sharing (with everyone or with people) requires `table-filter-views.publish`. */
  canPublish: boolean
}

/**
 * The Privata / Tutti / Persone control shared by the tables' save panel
 * (`FilterViewsControl`), the custom filter rule builder (spec 0158) and the
 * statistics' saved filters (spec 0454). "Persone" (spec 0455) opens the
 * people multi-select. A user without `table-filter-views.publish` never sees
 * the control at all, so `visibility` stays `private`.
 */
export function FilterViewVisibilityPicker({ sharing, canPublish }: FilterViewVisibilityPickerProps) {
  const { t } = useTranslation()
  // The owner is never a recipient (backend 422): not offered at all.
  const ownerId = useContext(AuthContext)?.user?.id
  const excludeIds = useMemo(() => (ownerId === undefined ? [] : [ownerId]), [ownerId])

  if (!canPublish) {
    return null
  }

  return (
    <div className="flex flex-col gap-2">
      <div role="group" aria-label={t('table.visibility')} className="grid grid-cols-3 gap-1 rounded-md bg-muted p-1">
        {VISIBILITY_OPTIONS.map((option) => (
          <VisibilityOption
            key={option}
            value={option}
            active={sharing.visibility === option}
            onSelect={sharing.setVisibility}
          />
        ))}
      </div>

      {sharing.visibility === 'users' ? (
        <AsyncPaginatedMultiSelect
          resource={USERS_FOR_SELECT_RESOURCE}
          value={sharing.recipientIds}
          onChange={sharing.setRecipientIds}
          selectedItems={sharing.knownRecipients}
          excludeIds={excludeIds}
          showAvatar
          labels={{
            placeholder: t('table.recipients.placeholder'),
            searchPlaceholder: t('table.recipients.search'),
            empty: t('table.recipients.empty'),
            error: t('table.recipients.loadError'),
            removeLabel: t('table.recipients.remove'),
            triggerLabel: t('table.recipients.label'),
            retry: t('common.retry'),
          }}
        />
      ) : null}
    </div>
  )
}

import { useMemo } from 'react'
import { X } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { SortableList } from '@/components/ui/sortable-list'
import { providerGridNamespace } from '@/features/ai-assistant-settings/provider-grid-texts'

interface ProviderOrderListProps {
  /** Tags in the order they are tried. */
  selected: string[]
  /** Name of a tag; a tag that is not served any more has no name and shows its identifier. */
  nameOf: (tag: string) => string
  /** Why a provider may not be used any more, as a text; null when it is fine. */
  noticeOf: (tag: string) => string | null
  disabled: boolean
  onChange: (selected: string[]) => void
}

/** The chosen providers as a numbered list, dragged or moved from the keyboard to set who is tried first. */
export function ProviderOrderList({ selected, nameOf, noticeOf, disabled, onChange }: ProviderOrderListProps) {
  const { t } = useTranslation(providerGridNamespace)
  const items = useMemo(() => selected.map((tag) => ({ id: tag })), [selected])

  return (
    <SortableList
      items={items}
      disabled={disabled}
      dragHandleLabel={t('dragHandle')}
      onReorder={onChange}
      renderItem={({ id }) => (
        <div className="flex items-center gap-2 text-sm">
          <span className="w-6 shrink-0 text-xs text-muted-foreground">{selected.indexOf(id) + 1}.</span>
          <span className="min-w-0 flex-1 truncate">{nameOf(id)}</span>
          {noticeOf(id) ? <span className="shrink-0 text-xs text-destructive">{noticeOf(id)}</span> : null}
          <Button
            type="button"
            variant="secondary"
            size="icon-xs"
            disabled={disabled}
            aria-label={t('remove', { name: nameOf(id) })}
            onClick={() => onChange(selected.filter((tag) => tag !== id))}
          >
            <X />
          </Button>
        </div>
      )}
    />
  )
}

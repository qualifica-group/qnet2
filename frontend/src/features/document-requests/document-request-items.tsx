import { useTranslation } from 'react-i18next'
import { DocumentRequestGroupBox } from '@/features/document-requests/document-request-group-box'
import { DocumentRequestItemRow } from '@/features/document-requests/document-request-item-row'
import { buildGroupTree, ungroupedItems } from '@/features/document-requests/document-request-group-tree'
import type { DocumentRequest } from '@/features/document-requests/types'

/** First-level groups on the card, deeper ones on the intermediate surface. */
const surfaceAt = (depth: number) => (depth === 0 ? 'bg-card' : 'bg-surface')

/** Items of a request nested by section, each with status, reason and number of files; items without a group go last (spec 0428 AC-017, 0442). */
export function DocumentRequestItems({ request }: { request: DocumentRequest }) {
  const { t } = useTranslation()
  const groups = buildGroupTree(request)
  const ungrouped = ungroupedItems(request)
  const renderItem = (item: DocumentRequest['items'][number]) => (
    <DocumentRequestItemRow key={item.id} request={request} item={item} />
  )

  if (groups.length === 0 && ungrouped.length === 0) {
    return <p className="px-1 text-xs text-muted-foreground">{t('documentRequests.items.empty')}</p>
  }

  return (
    <div className="flex flex-col gap-2">
      {groups.map((group) => (
        <DocumentRequestGroupBox key={group.key} group={group} renderItem={renderItem} surfaceAt={surfaceAt} />
      ))}
      {ungrouped.length > 0 ? (
        <DocumentRequestGroupBox
          group={{ key: 'ungrouped', name: t('documentRequests.items.ungrouped'), items: ungrouped, children: [] }}
          renderItem={renderItem}
          surfaceAt={surfaceAt}
        />
      ) : null}
    </div>
  )
}

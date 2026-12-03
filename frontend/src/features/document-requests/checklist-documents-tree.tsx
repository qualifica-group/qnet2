import type { TFunction } from 'i18next'
import { useTranslation } from 'react-i18next'
import { ChecklistDocumentRow } from '@/features/document-requests/checklist-document-row'
import { withCurrentDocuments } from '@/features/document-requests/checklist-documents'
import { DocumentRequestGroupBox } from '@/features/document-requests/document-request-group-box'
import { buildGroupTree, ungroupedItems } from '@/features/document-requests/document-request-group-tree'
import type { DocumentRequest, DocumentRequestItem } from '@/features/document-requests/types'
import { formatDate } from '@/lib/formatting/date-display'

/** Groups sit inside the request card: first level on the intermediate surface, then alternating. */
const surfaceAt = (depth: number) => (depth % 2 === 0 ? 'bg-surface' : 'bg-card')

/** Several requests over time on one work order: the date tells them apart (sent, or created while not yet sent). */
function requestDateLabel(request: DocumentRequest, t: TFunction): string {
  return request.sent_at
    ? `${t('documentRequests.meta.sentAt')} ${formatDate(request.sent_at)}`
    : `${t('documentRequests.tree.createdAt')} ${formatDate(request.created_at)}`
}

function RequestNode({ request }: { request: DocumentRequest }) {
  const { t } = useTranslation()
  const title = request.title ?? request.checklist.name
  const groups = buildGroupTree(request)
  const ungrouped = ungroupedItems(request)
  const renderItem = (item: DocumentRequestItem) => (
    <ChecklistDocumentRow key={item.id} request={request} item={withCurrentDocuments(item)} />
  )

  return (
    <article aria-label={title} className="flex flex-col gap-2 rounded-lg border bg-card p-3">
      <header className="flex flex-wrap items-baseline gap-x-2">
        <h4 className="min-w-0 break-words text-sm font-semibold">{title}</h4>
        <span className="text-xs text-muted-foreground">{requestDateLabel(request, t)}</span>
      </header>
      {groups.length === 0 && ungrouped.length === 0 ? (
        <p className="text-xs text-muted-foreground">{t('documentRequests.items.empty')}</p>
      ) : null}
      {groups.map((group) => (
        <DocumentRequestGroupBox key={group.key} group={group} renderItem={renderItem} surfaceAt={surfaceAt} />
      ))}
      {ungrouped.length > 0 ? (
        <DocumentRequestGroupBox
          group={{ key: 'ungrouped', name: t('documentRequests.tree.ungrouped'), items: ungrouped, children: [] }}
          renderItem={renderItem}
          surfaceAt={surfaceAt}
        />
      ) : null}
    </article>
  )
}

/** Documents received through the work order's checklist requests: request, groups, items, current files (spec 0443). */
export function ChecklistDocumentsTree({ requests }: { requests: DocumentRequest[] }) {
  return (
    <div className="flex flex-col gap-2">
      {requests.map((request) => (
        <RequestNode key={request.id} request={request} />
      ))}
    </div>
  )
}

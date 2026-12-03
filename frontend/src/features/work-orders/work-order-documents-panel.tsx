import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { DocumentsSection } from '@/features/attachments/documents-section'
import { useAbilities } from '@/features/auth/use-abilities'
import { checklistTreeRequests } from '@/features/document-requests/checklist-documents'
import { ChecklistDocumentsTree } from '@/features/document-requests/checklist-documents-tree'
import { useDocumentRequests } from '@/features/document-requests/use-document-requests'
import { WORK_ORDER_ATTACHABLE_ALIAS } from '@/features/work-orders/api'

interface WorkOrderDocumentsPanelProps {
  workOrderId: number
  canUpload: boolean
  canDelete: boolean
}

function PanelHeading({ children }: { children: ReactNode }) {
  return <h3 className="text-sm font-semibold">{children}</h3>
}

/** Checklist tree on top, the hand-uploaded files under "Altri documenti"; without a shown request only the flat list. */
function DocumentsWithChecklistTree({ workOrderId, uploads }: { workOrderId: number; uploads: ReactNode }) {
  const { t } = useTranslation()
  const query = useDocumentRequests(workOrderId)

  if (query.isError) {
    return (
      <div className="flex flex-col gap-3">
        <PanelHeading>{t('documentRequests.tree.title')}</PanelHeading>
        <div role="alert" className="flex flex-wrap items-center gap-2 text-sm text-destructive">
          {t('documentRequests.tree.loadError')}
          <Button type="button" variant="secondary" size="sm" onClick={() => void query.refetch()}>
            {t('common.retry')}
          </Button>
        </div>
        <PanelHeading>{t('documentRequests.tree.otherDocuments')}</PanelHeading>
        {uploads}
      </div>
    )
  }
  if (!query.data) {
    return (
      <div className="flex flex-col gap-3">
        <Skeleton className="h-16 w-full" />
        {uploads}
      </div>
    )
  }

  const requests = checklistTreeRequests(query.data.requests)
  if (requests.length === 0) {
    return uploads
  }

  return (
    <div className="flex flex-col gap-3">
      <PanelHeading>{t('documentRequests.tree.title')}</PanelHeading>
      <ChecklistDocumentsTree requests={requests} />
      <PanelHeading>{t('documentRequests.tree.otherDocuments')}</PanelHeading>
      {uploads}
    </div>
  )
}

/** "Documenti commessa" tab (spec 0443): checklist documents as a tree for who can see the requests, then the uploads. */
export function WorkOrderDocumentsPanel({ workOrderId, canUpload, canDelete }: WorkOrderDocumentsPanelProps) {
  const { can } = useAbilities()
  const uploads = (
    <DocumentsSection resource={WORK_ORDER_ATTACHABLE_ALIAS} id={workOrderId} canUpload={canUpload} canDelete={canDelete} />
  )

  return can('document-requests.viewAny') ? (
    <DocumentsWithChecklistTree workOrderId={workOrderId} uploads={uploads} />
  ) : (
    uploads
  )
}

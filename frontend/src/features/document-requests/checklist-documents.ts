import type { DocumentRequest, DocumentRequestItem } from '@/features/document-requests/types'

/** Requests shown in the work order's checklist documents tree (spec 0449): every one but the cancelled. */
export function checklistTreeRequests(requests: DocumentRequest[]): DocumentRequest[] {
  return requests.filter((request) => request.status !== 'cancelled')
}

/** The item with only its current files: older versions are not shown in the tree. */
export function withCurrentDocuments(item: DocumentRequestItem): DocumentRequestItem {
  const documents = item.documents.filter((document) => document.is_current)
  return { ...item, documents, documents_count: documents.length }
}

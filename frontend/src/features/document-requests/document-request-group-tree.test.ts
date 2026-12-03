import { describe, expect, it } from 'vitest'
import { checklistTreeRequests, withCurrentDocuments } from '@/features/document-requests/checklist-documents'
import { buildGroupTree, ungroupedItems } from '@/features/document-requests/document-request-group-tree'
import { buildDocument, buildItem, buildRequest } from '@/features/document-requests/document-request-fixtures'

describe('buildGroupTree', () => {
  it('nests subgroups under their parent and drops branches without items', () => {
    const request = buildRequest({
      sections: [
        { name: 'Societari', description: null, parent_index: null, depth: 1 },
        { name: 'Soci', description: null, parent_index: 0, depth: 2 },
        { name: 'Vuoto', description: null, parent_index: null, depth: 1 },
      ],
      items: [buildItem({ id: 1, section_index: 0 }), buildItem({ id: 2, section_index: 1, name: 'Documento soci' })],
    })

    const tree = buildGroupTree(request)

    expect(tree.map((group) => group.name)).toEqual(['Societari'])
    expect(tree[0].children.map((group) => group.name)).toEqual(['Soci'])
    expect(tree[0].children[0].items.map((item) => item.name)).toEqual(['Documento soci'])
  })

  it('collects items without a known section as ungrouped', () => {
    const request = buildRequest({ items: [buildItem({ id: 1, section_index: null }), buildItem({ id: 2, section_index: 7 })] })

    expect(ungroupedItems(request).map((item) => item.id)).toEqual([1, 2])
  })
})

describe('checklist documents', () => {
  it('drops cancelled requests only', () => {
    const requests = [
      buildRequest({ id: 1, status: 'cancelled' }),
      buildRequest({ id: 2, status: 'completed' }),
      buildRequest({ id: 3, status: 'expired' }),
      buildRequest({ id: 4, status: null }),
    ]

    expect(checklistTreeRequests(requests).map((request) => request.id)).toEqual([2, 3, 4])
  })

  it('keeps only the current files of an item', () => {
    const item = buildItem({
      documents: [buildDocument({ id: 1, is_current: false }), buildDocument({ id: 2 }), buildDocument({ id: 3, slot: 2 })],
      documents_count: 3,
    })

    const current = withCurrentDocuments(item)

    expect(current.documents.map((document) => document.id)).toEqual([2, 3])
    expect(current.documents_count).toBe(2)
  })
})

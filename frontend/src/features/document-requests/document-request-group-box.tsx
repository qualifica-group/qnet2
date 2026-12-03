import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'
import { branchItemCount, type DocumentRequestGroup } from '@/features/document-requests/document-request-group-tree'
import type { DocumentRequestItem } from '@/features/document-requests/types'

interface DocumentRequestGroupBoxProps {
  group: DocumentRequestGroup
  renderItem: (item: DocumentRequestItem) => ReactNode
  /** Surface class of a box at this depth (0 = first level): each level must stand out from the one holding it. */
  surfaceAt: (depth: number) => string
  depth?: number
}

/** One group of request items with its non-empty subgroups nested inside (spec 0452, 0449). */
export function DocumentRequestGroupBox({ group, renderItem, surfaceAt, depth = 0 }: DocumentRequestGroupBoxProps) {
  const visibleChildren = group.children.filter((child) => branchItemCount(child) > 0)

  return (
    <section aria-label={group.name} className={cn('rounded-md border', surfaceAt(depth))}>
      <h4 className="border-b bg-muted/40 px-3 py-1 text-xs font-semibold">{group.name}</h4>
      {group.items.length > 0 ? <ul className="divide-y divide-border/60">{group.items.map(renderItem)}</ul> : null}
      {visibleChildren.length > 0 ? (
        <div className="flex flex-col gap-2 p-2">
          {visibleChildren.map((child) => (
            <DocumentRequestGroupBox
              key={child.key}
              group={child}
              renderItem={renderItem}
              surfaceAt={surfaceAt}
              depth={depth + 1}
            />
          ))}
        </div>
      ) : null}
    </section>
  )
}

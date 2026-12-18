import type { ForSelectItem } from '@/features/for-select/types'
import { taskCategoryPathLabel, type TaskCategoryTreeNode } from '@/features/task-categories/use-task-category-tree'
import { TaskLookupBadge } from '@/features/tasks/task-lookup-badge'

/** Pixels of indent per tree depth level (spec 0154 D-1) — compact, per `ui-design.md` §2. */
const CATEGORY_INDENT_STEP_PX = 12

/** The badge attributes a category for-select item carries in `meta` (D-1 adds `parent_id`/`depth`). */
interface CategoryOptionMeta {
  color?: string
  icon?: string | null
  depth?: number
}

interface TaskCategoryOptionProps {
  item: ForSelectItem
  /** The best-effort full catalog (`useTaskCategoryTree`), for the ancestor path. */
  nodes: TaskCategoryTreeNode[]
}

/**
 * One category option (and the trigger's selected value, the SAME renderer per
 * `AsyncPaginatedSelect`) indented by its own `meta.depth` (D-1: the
 * for-select already returns the whole catalog in depth-first order) and
 * labelled with its full ancestor path ("Padre / Figlio") when `nodes` already
 * resolved it; falls back to the item's own name otherwise. Shared by the task
 * form and the segnatempo (spec 0460 D-7).
 */
export function TaskCategoryOption({ item, nodes }: TaskCategoryOptionProps) {
  const meta = (item as ForSelectItem & { meta?: CategoryOptionMeta }).meta
  const path = taskCategoryPathLabel(nodes, item.id)

  return (
    <span className="flex min-w-0 items-center" style={{ paddingLeft: (meta?.depth ?? 0) * CATEGORY_INDENT_STEP_PX }}>
      <TaskLookupBadge
        value={{ id: item.id, name: path ?? item.label, color: meta?.color ?? '', icon: meta?.icon ?? null }}
      />
    </span>
  )
}

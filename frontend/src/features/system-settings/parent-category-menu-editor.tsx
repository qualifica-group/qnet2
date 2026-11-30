import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { SortableList, type SortableListItem } from '@/components/ui/sortable-list'
import { Switch } from '@/components/ui/switch'
import { useSaveParentCategoryMenu } from '@/features/system-settings/use-parent-category-menus'
import type { ParentCategoryMenu, ParentCategoryMenuEntry } from '@/features/system-settings/types'

interface EntryRow extends SortableListItem, ParentCategoryMenuEntry {}

function toRows(entries: ParentCategoryMenuEntry[]): EntryRow[] {
  return entries.map((entry) => ({ ...entry, id: String(entry.product_category_id) }))
}

/** The rows in the order the list reports after a drag. */
function reorderBy(rows: EntryRow[], orderedIds: string[]): EntryRow[] {
  return orderedIds
    .map((id) => rows.find((row) => row.id === id))
    .filter((row): row is EntryRow => row !== undefined)
}

interface ParentCategoryMenuEditorProps {
  menu: ParentCategoryMenu
}

/**
 * One menu's parent category entries (spec 0440): drag to order, a switch to
 * show or hide, saved together. Edits a local copy, re-seeded whenever the
 * server menu changes (React's adjust-state-on-prop-change recipe).
 */
export function ParentCategoryMenuEditor({ menu }: ParentCategoryMenuEditorProps) {
  const { t } = useTranslation('systemSettings')
  const save = useSaveParentCategoryMenu()
  const [rows, setRows] = useState<EntryRow[]>(() => toRows(menu.entries))
  const [syncedEntries, setSyncedEntries] = useState(menu.entries)
  if (menu.entries !== syncedEntries) {
    setSyncedEntries(menu.entries)
    setRows(toRows(menu.entries))
  }

  if (rows.length === 0) {
    return <p className="text-sm text-muted-foreground">{t('menus.empty')}</p>
  }

  const shown = rows.filter((row) => row.is_enabled).length
  const setEnabled = (id: string, isEnabled: boolean) =>
    setRows((current) => current.map((row) => (row.id === id ? { ...row, is_enabled: isEnabled } : row)))
  const setAllEnabled = (isEnabled: boolean) =>
    setRows((current) => current.map((row) => ({ ...row, is_enabled: isEnabled })))
  const handleSave = () =>
    save.mutate({
      module: menu.module,
      entries: rows.map(({ product_category_id, is_enabled }) => ({ product_category_id, is_enabled })),
    })

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center gap-2">
        <span className="text-xs text-muted-foreground">{t('menus.shownCount', { shown, total: rows.length })}</span>
        <Button type="button" variant="secondary" size="xs" onClick={() => setAllEnabled(true)} disabled={shown === rows.length}>
          {t('menus.showAll')}
        </Button>
        <Button type="button" variant="secondary" size="xs" onClick={() => setAllEnabled(false)} disabled={shown === 0}>
          {t('menus.hideAll')}
        </Button>
      </div>

      <SortableList
        items={rows}
        dragHandleLabel={t('menus.dragHandle')}
        onReorder={(orderedIds) => setRows((current) => reorderBy(current, orderedIds))}
        className="max-w-xl"
        renderItem={(row) => (
          <div className="flex min-w-0 items-center justify-between gap-2">
            <span className={row.is_enabled ? 'truncate' : 'truncate text-muted-foreground'}>{row.name}</span>
            <Switch
              checked={row.is_enabled}
              onCheckedChange={(checked) => setEnabled(row.id, checked)}
              aria-label={t('menus.shownLabel', { name: row.name })}
            />
          </div>
        )}
      />

      <div>
        <Button type="button" size="sm" onClick={handleSave} disabled={save.isPending}>
          {save.isPending ? t('menus.saving') : t('menus.save')}
        </Button>
      </div>
    </div>
  )
}

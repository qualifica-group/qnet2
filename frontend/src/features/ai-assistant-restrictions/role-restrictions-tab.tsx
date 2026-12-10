import { useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { ColDef } from 'ag-grid-community'
import { ClientGrid } from '@/components/data-table/client-grid'
import { checkedActions } from '@/features/ai-assistant-restrictions/restriction-logic'
import { formatLastChange, lastChangeColumn, restrictionColumns } from '@/features/ai-assistant-restrictions/restriction-grid-columns'
import type { RestrictionGridRow } from '@/features/ai-assistant-restrictions/restriction-grid-row'
import { RestrictionTabFrame } from '@/features/ai-assistant-restrictions/restriction-tab-frame'
import type { useRoleRestrictionsEditor } from '@/features/ai-assistant-restrictions/use-role-restrictions-editor'
import { AI_ACTIONS } from '@/features/ai-assistant-restrictions/types'

const MAX_VISIBLE_ROWS = 15

/** "Groups" tab: one row per role, four "Forbid ..." boxes; forbidding the reading checks and locks the rest. */
export function RoleRestrictionsTab({ editor }: { editor: ReturnType<typeof useRoleRestrictionsEditor> }) {
  const { t, i18n } = useTranslation('aiAssistantRestrictions')
  const [search, setSearch] = useState('')
  const { rows, toggle } = editor

  const gridRows = useMemo<RestrictionGridRow[]>(
    () =>
      rows
        .filter(({ role }) => role.name.toLowerCase().includes(search.trim().toLowerCase()))
        .map(({ role, explicit }) => {
          const checked = checkedActions(explicit)
          const readForbidden = checked.read
          return {
            id: role.id,
            name: role.name,
            cells: Object.fromEntries(
              AI_ACTIONS.map((action) => [action, { checked: checked[action], locked: readForbidden && action !== 'read' }]),
            ) as RestrictionGridRow['cells'],
            lastChange: formatLastChange(role, i18n.language, t),
          }
        }),
    [rows, search, i18n.language, t],
  )

  const columnDefs = useMemo<ColDef<RestrictionGridRow>[]>(
    () => [...restrictionColumns<RestrictionGridRow>(t, toggle), lastChangeColumn<RestrictionGridRow>(t)],
    [t, toggle],
  )

  return (
    <RestrictionTabFrame
      search={search}
      onSearchChange={setSearch}
      isLoading={editor.isLoading}
      isError={editor.isError}
      isEmpty={gridRows.length === 0}
      isPending={editor.isPending}
      isDirty={editor.isDirty}
      onSave={editor.submit}
      hint={t('roles.hint')}
    >
      <ClientGrid<RestrictionGridRow>
        columnDefs={columnDefs}
        getRowId={(row) => String(row.id)}
        interactiveCells
        label={t('tabs.roles')}
        maxRows={MAX_VISIBLE_ROWS}
        rowData={gridRows}
      />
    </RestrictionTabFrame>
  )
}

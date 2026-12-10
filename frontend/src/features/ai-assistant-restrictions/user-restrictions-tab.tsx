import { useId, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { ColDef } from 'ag-grid-community'
import { ClientGrid } from '@/components/data-table/client-grid'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { hasOverrides, userAction } from '@/features/ai-assistant-restrictions/restriction-logic'
import { formatLastChange, lastChangeColumn, restrictionColumns } from '@/features/ai-assistant-restrictions/restriction-grid-columns'
import type { UserGridRow } from '@/features/ai-assistant-restrictions/restriction-grid-row'
import { ResetCell } from '@/features/ai-assistant-restrictions/restriction-reset-cell'
import { RestrictionTabFrame } from '@/features/ai-assistant-restrictions/restriction-tab-frame'
import type { useUserRestrictionsEditor } from '@/features/ai-assistant-restrictions/use-user-restrictions-editor'
import { AI_ACTIONS } from '@/features/ai-assistant-restrictions/types'

const MAX_VISIBLE_ROWS = 15

/** "People" tab: the effective state of each person; a click gives the person an own setting, "Back to group" removes them. */
export function UserRestrictionsTab({ editor }: { editor: ReturnType<typeof useUserRestrictionsEditor> }) {
  const { t, i18n } = useTranslation('aiAssistantRestrictions')
  const ownOnlyId = useId()
  const [search, setSearch] = useState('')
  const [ownOnly, setOwnOnly] = useState(false)
  const { rows, toggle, backToGroup } = editor

  const gridRows = useMemo<UserGridRow[]>(
    () =>
      rows
        .filter(({ user, overrides }) => user.name.toLowerCase().includes(search.trim().toLowerCase()) && (!ownOnly || hasOverrides(overrides)))
        .map(({ user, overrides }) => ({
          id: user.id,
          name: user.name,
          roles: user.roles.join(', '),
          hasOwn: hasOverrides(overrides),
          cells: Object.fromEntries(AI_ACTIONS.map((action) => [action, userAction(user, overrides, action)])) as UserGridRow['cells'],
          lastChange: formatLastChange(user, i18n.language, t),
        })),
    [rows, search, ownOnly, i18n.language, t],
  )

  const columnDefs = useMemo<ColDef<UserGridRow>[]>(() => {
    const [name, ...actions] = restrictionColumns<UserGridRow>(t, toggle)
    return [
      name,
      { colId: 'roles', valueGetter: ({ data }) => data?.roles, headerName: t('columns.roles'), flex: 1, minWidth: 130 },
      ...actions,
      {
        colId: 'reset',
        headerName: t('columns.reset'),
        minWidth: 150,
        sortable: false,
        cellRenderer: ResetCell,
        cellRendererParams: { label: t('own.backToGroup'), onReset: backToGroup },
      },
      lastChangeColumn<UserGridRow>(t),
    ]
  }, [t, toggle, backToGroup])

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
      hint={t('users.hint')}
      filters={
        <div className="flex items-center gap-2">
          <Checkbox id={ownOnlyId} checked={ownOnly} onCheckedChange={(next) => setOwnOnly(next === true)} />
          <Label htmlFor={ownOnlyId} className="text-xs">{t('own.onlyOwn')}</Label>
        </div>
      }
    >
      <ClientGrid<UserGridRow>
        columnDefs={columnDefs}
        getRowId={(row) => String(row.id)}
        interactiveCells
        label={t('tabs.users')}
        maxRows={MAX_VISIBLE_ROWS}
        rowData={gridRows}
      />
    </RestrictionTabFrame>
  )
}

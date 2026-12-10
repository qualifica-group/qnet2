import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import type { ColDef } from 'ag-grid-community'
import { ClientGrid } from '@/components/data-table/client-grid'
import type { ModelFamily } from '@/features/ai-assistant-settings/contracts'
import { formatDate } from '@/lib/formatting/date-display'

const COLUMNS_STORAGE_KEY = 'ai-families'

interface FamiliesGridProps {
  families: ModelFamily[]
  onOpenFamily: (family: string) => void
}

/** First level of the OpenRouter view: family, number of models, date of the newest one (newest first). */
export function FamiliesGrid({ families, onOpenFamily }: FamiliesGridProps) {
  const { t } = useTranslation('aiAssistantCatalog')
  const none = t('models.none')
  const columnDefs = useMemo<ColDef<ModelFamily>[]>(
    () => [
      { colId: 'name', headerName: t('families.name'), field: 'name', flex: 2, minWidth: 160 },
      { colId: 'model_count', headerName: t('families.modelCount'), field: 'model_count', type: 'numericColumn', minWidth: 100, maxWidth: 140 },
      {
        colId: 'latest_release_at',
        headerName: t('families.latestRelease'),
        field: 'latest_release_at',
        initialSort: 'desc',
        minWidth: 140,
        valueFormatter: ({ value }) => (value ? formatDate(value) : none),
      },
    ],
    [none, t],
  )

  return (
    <ClientGrid<ModelFamily>
      columnDefs={columnDefs}
      columnsPanel={{ storageKey: COLUMNS_STORAGE_KEY }}
      getRowId={(family) => family.name}
      maxRows={12}
      minRows={3}
      label={t('families.title')}
      onRowActivate={(family) => onOpenFamily(family.name)}
      rowData={families}
    />
  )
}

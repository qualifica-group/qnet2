import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import type { ColDef } from 'ag-grid-community'
import { formatContext } from '@/features/ai-assistant-settings/catalog/catalog-format'
import { ClientGrid } from '@/components/data-table/client-grid'
import { ModelModalityIcons } from '@/features/ai-assistant-settings/catalog/model-modality-icons'
import type { ModelDescriptor, ModelPrices } from '@/features/ai-assistant-settings/contracts'
import { formatPrice } from '@/features/ai-assistant-settings/format'
import { buildUsageColumns } from '@/features/ai-assistant-settings/usage-stats'
import { formatDate } from '@/lib/formatting/date-display'

interface ModelsGridProps {
  models: ModelDescriptor[]
  /** Show the family column: needed when the models of several families share the grid (search). */
  showFamily: boolean
  /** Trend and tool usage: only OpenRouter has them. */
  showUsage: boolean
  selectedModelId: string | null
  onSelectModel: (model: ModelDescriptor) => void
  label: string
}

type PriceKey = keyof Pick<ModelPrices, 'input' | 'output' | 'cache_read'>

/** Secondary columns: the panel adds them back. */
const HIDDEN_BY_DEFAULT = new Set(['max_output_tokens', 'price_cache_read', 'reasoning_levels', 'trend_rank', 'tool_usage_7d'])
const COLUMNS_STORAGE_KEY = 'ai-models'

const PRICE_COLUMNS: [PriceKey, string][] = [['input', 'models.priceInput'], ['output', 'models.priceOutput'], ['cache_read', 'models.priceCacheRead']]

/**
 * Second level of a service view: in the order the caller chose (the models arrive already sorted); prices and dates sort as numbers and dates. Each price
 * column appears when at least one model has that price (Anthropic lists none: they are set on the service section).
 */
export function ModelsGrid({ models, showFamily, showUsage, selectedModelId, onSelectModel, label }: ModelsGridProps) {
  const { t } = useTranslation('aiAssistantCatalog')
  const { t: tUsage, i18n } = useTranslation('aiAssistantUsage')
  const none = t('models.none')
  const pricedKeys = useMemo(() => PRICE_COLUMNS.filter(([key]) => models.some((model) => model.prices[key] != null)), [models])
  const columnDefs = useMemo<ColDef<ModelDescriptor>[]>(() => {
    // Sorting reads the number; the cell shows the exact decimal string the backend sent.
    const price = (key: PriceKey, headerKey: string): ColDef<ModelDescriptor> => ({
      colId: `price_${key}`,
      headerName: t(headerKey),
      type: 'numericColumn',
      minWidth: 110,
      valueGetter: ({ data }) => (data?.prices[key] == null ? null : Number(data.prices[key])),
      valueFormatter: ({ data }) => formatPrice(data?.prices[key] ?? null, none),
    })
    const tokens = (colId: 'context_length' | 'max_output_tokens', headerKey: string): ColDef<ModelDescriptor> => ({
      colId,
      headerName: t(headerKey),
      field: colId,
      type: 'numericColumn',
      minWidth: 100,
      valueFormatter: ({ value }) => (value ? formatContext(value) : none),
    })

    const columns: ColDef<ModelDescriptor>[] = [
      ...(showFamily ? [{ colId: 'family', headerName: t('models.family'), field: 'family', minWidth: 120 } satisfies ColDef<ModelDescriptor>] : []),
      { colId: 'name', headerName: t('models.name'), field: 'name', flex: 2, minWidth: 180 },
      {
        colId: 'released_at',
        headerName: t('models.releasedAt'),
        field: 'released_at',
        minWidth: 120,
        valueFormatter: ({ value }) => (value ? formatDate(value) : none),
      },
      tokens('context_length', 'models.context'),
      tokens('max_output_tokens', 'models.maxOutput'),
      ...pricedKeys.map(([key, headerKey]) => price(key, headerKey)),
      {
        colId: 'inputs',
        headerName: t('models.inputs'),
        field: 'inputs',
        sortable: false,
        minWidth: 110,
        cellRenderer: ({ data }: { data?: ModelDescriptor }) => (data ? <ModelModalityIcons group="inputs" modalities={data.inputs} /> : null),
      },
      {
        colId: 'outputs',
        headerName: t('models.outputs'),
        field: 'outputs',
        sortable: false,
        minWidth: 110,
        cellRenderer: ({ data }: { data?: ModelDescriptor }) => (data ? <ModelModalityIcons group="outputs" modalities={data.outputs} /> : null),
      },
      {
        colId: 'reasoning_levels',
        headerName: t('models.reasoning'),
        minWidth: 150,
        valueGetter: ({ data }) => data?.reasoning_levels.join(', ') || none,
      },
      ...(showUsage ? buildUsageColumns<ModelDescriptor>(tUsage, i18n.language) : []),
    ]
    return columns.map((column) => (HIDDEN_BY_DEFAULT.has(column.colId ?? '') ? { ...column, hide: true } : column))
  }, [i18n.language, none, pricedKeys, showFamily, showUsage, t, tUsage])

  return (
    <ClientGrid<ModelDescriptor>
      columnDefs={columnDefs}
      columnsPanel={{ storageKey: COLUMNS_STORAGE_KEY }}
      getRowId={(model) => model.id}
      label={label}
      maxRows={12}
      minRows={3}
      onRowActivate={onSelectModel}
      rowClassRules={{ 'bg-accent': ({ data }) => data?.id === selectedModelId }}
      rowData={models}
    />
  )
}

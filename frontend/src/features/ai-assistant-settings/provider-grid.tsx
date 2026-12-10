import { useId, useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import type { ColDef } from 'ag-grid-community'
import { ClientGrid } from '@/components/data-table/client-grid'
import type { ModelProvider, ProviderSpeed } from '@/features/ai-assistant-settings/contracts'
import { providerGridNamespace } from '@/features/ai-assistant-settings/provider-grid-texts'
import { formatPrice } from '@/features/ai-assistant-settings/format'

const COLUMNS_STORAGE_KEY = 'ai-providers'
const SELECTED_ROW_CLASS = 'ag-row-selected'

interface ProviderGridProps {
  providers: ModelProvider[]
  speed: ProviderSpeed
  /** Tag of the preferred provider; null is "Fastest at the moment". */
  preferred: string | null
  onChange: (preferred: string | null) => void
  disabled?: boolean
}

/** Providers of the main model with speed, availability and prices; a click fixes one as preferred. */
export function ProviderGrid({ providers, speed, preferred, onChange, disabled = false }: ProviderGridProps) {
  // Own group per grid: two grids open at once must not share one radio selection
  const groupName = useId()
  const { t } = useTranslation(providerGridNamespace)
  const none = t('notAvailable')

  const columnDefs = useMemo<ColDef<ModelProvider>[]>(() => {
    const column = (colId: string, header: string, get: (p: ModelProvider) => string | number | null, format: (v: string | number | null) => string): ColDef<ModelProvider> => ({
      colId,
      headerName: header,
      valueGetter: ({ data }) => (data ? get(data) : null),
      valueFormatter: ({ value }) => format(value as string | number | null),
      flex: 1,
      minWidth: 110,
    })
    const orNone = (v: string | number | null) => (v === null ? none : String(v))

    return [
      { ...column('name', t('columns.provider'), (p) => p.name, orNone), flex: 2, minWidth: 160 },
      column('latency', t('columns.latency'), (p) => p.latency_ms, (v) => (v === null ? none : t('latencyUnit', { value: v }))),
      column('throughput', t('columns.throughput'), (p) => p.throughput_tps, (v) => (v === null ? none : t('throughputUnit', { value: v }))),
      column('uptime', t('columns.uptime'), (p) => p.uptime_pct, (v) => (v === null ? none : `${v}%`)),
      column('quantization', t('columns.quantization'), (p) => p.quantization, orNone),
      column('input', t('columns.input'), (p) => p.prices.input, (v) => formatPrice(v as string | null, none)),
      column('output', t('columns.output'), (p) => p.prices.output, (v) => formatPrice(v as string | null, none)),
      column('cacheRead', t('columns.cacheRead'), (p) => p.prices.cache_read, (v) => formatPrice(v as string | null, none)),
    ]
  }, [none, t])

  return (
    <div className="space-y-2">
      <label className="flex cursor-pointer items-start gap-2 text-sm">
        <input
          type="radio"
          name={groupName}
          checked={preferred === null}
          onChange={() => onChange(null)}
          disabled={disabled}
          aria-labelledby={`${groupName}-label`}
          aria-describedby={`${groupName}-hint`}
          className="mt-1"
        />
        <span>
          <span id={`${groupName}-label`} className="font-medium">{t('fastest')}</span>
          <span id={`${groupName}-hint`} className="block text-xs text-muted-foreground">{t('fastestHint')}</span>
        </span>
      </label>

      {speed !== 'available' ? (
        <p role="status" className="text-xs text-muted-foreground">{t(`speed.${speed}`)}</p>
      ) : null}

      {providers.length === 0 ? (
        <p className="text-sm text-muted-foreground">{t('empty')}</p>
      ) : (
        <>
          <p className="text-xs text-muted-foreground">{t('pickHint')}</p>
          <ClientGrid<ModelProvider>
            columnDefs={columnDefs}
            columnsPanel={{ storageKey: COLUMNS_STORAGE_KEY }}
            getRowId={(provider) => provider.tag}
            onRowActivate={(provider) => {
              if (!disabled) onChange(provider.tag)
            }}
            rowClassRules={{ [SELECTED_ROW_CLASS]: ({ data }) => data?.tag === preferred }}
            rowData={providers}
          />
        </>
      )}
    </div>
  )
}

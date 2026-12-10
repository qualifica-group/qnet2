import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import type { ColDef } from 'ag-grid-community'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme, estimateGridHeight } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import type { ModelProvider } from '@/features/ai-assistant-settings/contracts'
import { formatPrice } from '@/features/ai-assistant-settings/format'
import { providerGridNamespace } from '@/features/ai-assistant-settings/provider-grid-texts'

setupAgGrid()

/** Whether the speed figures of the list arrived (`ProviderSpeedStatus` of the backend). */
export type ProviderSpeed = 'available' | 'no_key' | 'unavailable'

const FASTEST_NAME = 'provider-preference'
const SELECTED_ROW_CLASS = 'ag-row-selected'

interface ProviderGridProps {
  providers: ModelProvider[]
  speed: ProviderSpeed
  /** Tag of the preferred provider; null is "Fastest at the moment". */
  preferred: string | null
  onChange: (preferred: string | null) => void
}

/** Providers of the main model with speed, availability and prices; a click fixes one as preferred. */
export function ProviderGrid({ providers, speed, preferred, onChange }: ProviderGridProps) {
  const { t, i18n } = useTranslation(providerGridNamespace)
  const { factor } = useUiScale()
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = useMemo(() => (i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN), [i18n.language])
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
          name={FASTEST_NAME}
          checked={preferred === null}
          onChange={() => onChange(null)}
          aria-labelledby={`${FASTEST_NAME}-label`}
          aria-describedby={`${FASTEST_NAME}-hint`}
          className="mt-1"
        />
        <span>
          <span id={`${FASTEST_NAME}-label`} className="font-medium">{t('fastest')}</span>
          <span id={`${FASTEST_NAME}-hint`} className="block text-xs text-muted-foreground">{t('fastestHint')}</span>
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
          <div className="overflow-hidden rounded-xl border border-border bg-card shadow-sm" style={{ height: estimateGridHeight(providers.length, factor) }}>
            <AgGridReact<ModelProvider>
              columnDefs={columnDefs}
              getRowId={({ data }) => data.tag}
              getRowClass={({ data }) => (data?.tag === preferred ? SELECTED_ROW_CLASS : undefined)}
              localeText={localeText}
              onRowClicked={({ data }) => data && onChange(data.tag)}
              rowData={providers}
              suppressCellFocus
              suppressContextMenu
              theme={theme}
            />
          </div>
        </>
      )}
    </div>
  )
}

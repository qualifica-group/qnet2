import { useCallback, useId, useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import type { ColDef } from 'ag-grid-community'
import { ClientGrid } from '@/components/data-table/client-grid'
import type { ExcludedProvider, ModelProvider, ProviderSpeed } from '@/features/ai-assistant-settings/contracts'
import { ProviderChoiceCell, type ProviderRow } from '@/features/ai-assistant-settings/provider-choice-cell'
import { ProviderOrderList } from '@/features/ai-assistant-settings/provider-order-list'
import { providerGridNamespace } from '@/features/ai-assistant-settings/provider-grid-texts'
import { formatPrice } from '@/features/ai-assistant-settings/format'

const COLUMNS_DOMAIN = 'ai-assistant-providers'

interface ProviderGridProps {
  providers: ModelProvider[]
  /** Serve the model but are out of the data rules. */
  excluded?: ExcludedProvider[]
  /** Only zero-retention providers are allowed: an excluded one is then certainly refused, otherwise it only may be. */
  zdr?: boolean
  speed: ProviderSpeed
  /** Tags of the preferred providers in the order they are tried; empty is "Fastest at the moment". */
  selected: string[]
  onChange: (selected: string[]) => void
  disabled?: boolean
}

/** Providers of the main model with speed, availability and prices; a box chooses each one and the numbered list sets the order. */
export function ProviderGrid({ providers, excluded = [], zdr = false, speed, selected, onChange, disabled = false }: ProviderGridProps) {
  // Own name and ids per grid: two grids open at once must not share the radio of «Fastest» nor its labels
  const groupName = useId()
  const { t } = useTranslation(providerGridNamespace)
  const none = t('notAvailable')
  const rows = useMemo<ProviderRow[]>(() => providers.map((provider) => ({ ...provider, chosen: selected.includes(provider.tag) })), [providers, selected])
  const nameOf = (tag: string) => providers.find((provider) => provider.tag === tag)?.name ?? excluded.find((provider) => provider.tag === tag)?.name ?? tag
  const noticeOf = (tag: string) => {
    if (providers.some((provider) => provider.tag === tag)) return null
    if (excluded.some((provider) => provider.tag === tag)) return t(zdr ? 'notice.notAllowed' : 'notice.unverifiable')
    return t('notice.gone')
  }
  const toggle = useCallback(
    (tag: string, chosen: boolean) => onChange(chosen ? [...selected, tag] : selected.filter((current) => current !== tag)),
    [selected, onChange],
  )

  const columnDefs = useMemo<ColDef<ProviderRow>[]>(() => {
    const column = (colId: string, header: string, get: (p: ModelProvider) => string | number | null, format: (v: string | number | null) => string): ColDef<ProviderRow> => ({
      colId,
      headerName: header,
      valueGetter: ({ data }) => (data ? get(data) : null),
      valueFormatter: ({ value }) => format(value as string | number | null),
      flex: 1,
      minWidth: 110,
    })
    const orNone = (v: string | number | null) => (v === null ? none : String(v))

    return [
      {
        colId: 'chosen',
        headerName: t('columns.chosen'),
        width: 90,
        sortable: false,
        cellRenderer: ProviderChoiceCell,
        cellRendererParams: { disabled, label: (name: string) => t('choose', { name }), onToggle: toggle },
      },
      { ...column('name', t('columns.provider'), (p) => p.name, orNone), flex: 2, minWidth: 160 },
      column('latency', t('columns.latency'), (p) => p.latency_ms, (v) => (v === null ? none : t('latencyUnit', { value: v }))),
      column('throughput', t('columns.throughput'), (p) => p.throughput_tps, (v) => (v === null ? none : t('throughputUnit', { value: v }))),
      column('uptime', t('columns.uptime'), (p) => p.uptime_pct, (v) => (v === null ? none : `${v}%`)),
      column('quantization', t('columns.quantization'), (p) => p.quantization, orNone),
      column('input', t('columns.input'), (p) => p.prices.input, (v) => formatPrice(v as string | null, none)),
      column('output', t('columns.output'), (p) => p.prices.output, (v) => formatPrice(v as string | null, none)),
      column('cacheRead', t('columns.cacheRead'), (p) => p.prices.cache_read, (v) => formatPrice(v as string | null, none)),
    ]
  }, [none, t, disabled, toggle])

  return (
    <div className="space-y-2">
      <label className="flex cursor-pointer items-start gap-2 text-sm">
        <input
          type="radio"
          name={groupName}
          checked={selected.length === 0}
          onChange={() => onChange([])}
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

      {selected.length > 0 ? (
        <ProviderOrderList selected={selected} nameOf={nameOf} noticeOf={noticeOf} disabled={disabled} onChange={onChange} />
      ) : null}

      {speed !== 'available' ? (
        <p role="status" className="text-xs text-muted-foreground">{t(`speed.${speed}`)}</p>
      ) : null}

      {providers.length === 0 ? (
        <p className="text-sm text-muted-foreground">{t('empty')}</p>
      ) : (
        <>
          <p className="text-xs text-muted-foreground">{t('pickHint')}</p>
          <ClientGrid<ProviderRow>
            columnDefs={columnDefs}
            columnsPanel={{ domain: COLUMNS_DOMAIN }}
            getRowId={(provider) => provider.tag}
            interactiveCells
            rowData={rows}
          />
        </>
      )}
    </div>
  )
}

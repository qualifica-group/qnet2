import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import type { ColDef, ICellRendererParams } from 'ag-grid-community'
import i18n from '@/i18n'
import type { ModelProvider } from '@/features/ai-assistant-settings/contracts'
import { ProviderGrid } from '@/features/ai-assistant-settings/provider-grid'
import { providerGridNamespace, providerGridTexts } from '@/features/ai-assistant-settings/provider-grid-texts'

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
// The column choice is kept by the shared table's preferences; its own test is client-grid-columns-panel.test.tsx.
vi.mock('@/components/data-table/use-client-grid-columns', () => ({ useClientGridColumns: () => ({ loading: false, initialState: undefined, saveColumns: () => {} }) }))

// AG Grid stands in as a plain table that still runs the real value getters, formatters and row click.
vi.mock('ag-grid-react', () => ({
  AgGridReact: ({
    columnDefs,
    rowData,
    onRowClicked,
    rowClassRules,
  }: {
    columnDefs: ColDef<ModelProvider>[]
    rowData: ModelProvider[]
    onRowClicked: (event: { data: ModelProvider }) => void
    rowClassRules: Record<string, (params: { data: ModelProvider }) => boolean>
  }) => (
    <table>
      <tbody>
        {rowData.map((row) => (
          <tr key={row.tag} className={Object.entries(rowClassRules).filter(([, applies]) => applies({ data: row })).map(([name]) => name).join(' ')} data-testid={`row-${row.tag}`} onClick={() => onRowClicked({ data: row })}>
            {columnDefs.map((def) => (
              <td key={def.colId}>
                {(def.valueFormatter as (p: { value: unknown; data: ModelProvider }) => string)({
                  value: (def.valueGetter as (p: { data: ModelProvider }) => unknown)({ data: row }),
                  data: row,
                }) ??
                  (def.cellRenderer as (p: ICellRendererParams<ModelProvider>) => string)?.({ data: row } as ICellRendererParams<ModelProvider>)}
              </td>
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  ),
}))

const prices = { input: '0.3', output: '1.2', cache_read: null, cache_write: null, reasoning: null }
const fast: ModelProvider = { name: 'Fast Inc', tag: 'fast', latency_ms: 420, throughput_tps: 88.5, uptime_pct: 99.5, quantization: 'fp8', zdr: true, prices }
const noSpeed: ModelProvider = { ...fast, name: 'Quiet', tag: 'quiet', latency_ms: null, throughput_tps: null, uptime_pct: null, quantization: null }

beforeAll(async () => {
  await i18n.changeLanguage('en')
  for (const lng of ['en', 'it'] as const) {
    i18n.addResourceBundle(lng, providerGridNamespace, providerGridTexts[lng], true, true)
  }
})

describe('ProviderGrid', () => {
  it('shows speed, availability and prices of each provider, with a placeholder for what is missing', () => {
    render(<ProviderGrid providers={[fast, noSpeed]} speed="available" preferred={null} onChange={() => {}} />)

    const row = screen.getByTestId('row-fast')
    expect(row).toHaveTextContent('Fast Inc')
    expect(row).toHaveTextContent('420 ms')
    expect(row).toHaveTextContent('88.5 tok/s')
    expect(row).toHaveTextContent('99.5%')
    expect(row).toHaveTextContent('fp8')
    expect(row).toHaveTextContent('0,30 $')
    expect(screen.getByTestId('row-quiet')).toHaveTextContent('-')
  })

  it('has "Fastest at the moment" selected when no provider is preferred, and picks it back', () => {
    const onChange = vi.fn()
    render(<ProviderGrid providers={[fast]} speed="available" preferred="fast" onChange={onChange} />)

    const fastest = screen.getByRole('radio', { name: 'Fastest at the moment' })
    expect(fastest).not.toBeChecked()
    fireEvent.click(fastest)
    expect(onChange).toHaveBeenCalledWith(null)
  })

  it('fixes a provider as preferred on row click and marks it', () => {
    const onChange = vi.fn()
    render(<ProviderGrid providers={[fast, noSpeed]} speed="available" preferred="quiet" onChange={onChange} />)

    expect(screen.getByRole('radio', { name: 'Fastest at the moment' })).not.toBeChecked()
    expect(screen.getByTestId('row-quiet')).toHaveClass('ag-row-selected')
    fireEvent.click(screen.getByTestId('row-fast'))
    expect(onChange).toHaveBeenCalledWith('fast')
  })

  it('moves the mark when the preferred provider changes (rules are re-evaluated, classes never pile up)', () => {
    const { rerender } = render(<ProviderGrid providers={[fast, noSpeed]} speed="available" preferred="fast" onChange={() => {}} />)
    expect(screen.getByTestId('row-fast')).toHaveClass('ag-row-selected')

    rerender(<ProviderGrid providers={[fast, noSpeed]} speed="available" preferred="quiet" onChange={() => {}} />)
    expect(screen.getByTestId('row-fast')).not.toHaveClass('ag-row-selected')
    expect(screen.getByTestId('row-quiet')).toHaveClass('ag-row-selected')
  })

  it('says with a fixed text when speed figures are missing', () => {
    const { rerender } = render(<ProviderGrid providers={[noSpeed]} speed="no_key" preferred={null} onChange={() => {}} />)
    expect(screen.getByRole('status')).toHaveTextContent('Latency and tokens per second appear only when an OpenRouter key is saved.')

    rerender(<ProviderGrid providers={[noSpeed]} speed="unavailable" preferred={null} onChange={() => {}} />)
    expect(screen.getByRole('status')).toHaveTextContent('OpenRouter did not send latency and tokens per second right now.')

    rerender(<ProviderGrid providers={[fast]} speed="available" preferred={null} onChange={() => {}} />)
    expect(screen.queryByRole('status')).toBeNull()
  })

  it('says so when no provider matches the criteria, and keeps the fastest option', () => {
    render(<ProviderGrid providers={[]} speed="available" preferred={null} onChange={() => {}} />)

    expect(screen.getByText('No provider serves this model with the data collection criteria set.')).toBeInTheDocument()
    expect(screen.getByRole('radio', { name: 'Fastest at the moment' })).toBeChecked()
  })

  it('has the same keys in Italian and English', () => {
    const keys = (tree: object, prefix = ''): string[] =>
      Object.entries(tree).flatMap(([k, v]) => (typeof v === 'string' ? [`${prefix}${k}`] : keys(v, `${prefix}${k}.`)))
    expect(keys(providerGridTexts.it).sort()).toEqual(keys(providerGridTexts.en).sort())
  })

  it('gives each grid its own radio group, so two open grids do not share one selection', () => {
    render(
      <>
        <ProviderGrid providers={[fast]} speed="available" preferred={null} onChange={() => {}} />
        <ProviderGrid providers={[fast]} speed="available" preferred={null} onChange={() => {}} />
      </>,
    )

    const [first, second] = screen.getAllByRole('radio', { name: 'Fastest at the moment' })
    expect(first.getAttribute('name')).not.toBe(second.getAttribute('name'))
  })

  it('ignores the fastest option and row clicks when disabled', () => {
    const onChange = vi.fn()
    render(<ProviderGrid providers={[fast]} speed="available" preferred="fast" onChange={onChange} disabled />)

    const fastest = screen.getByRole('radio', { name: 'Fastest at the moment' })
    expect(fastest).toBeDisabled()
    fireEvent.click(screen.getByTestId('row-fast'))
    expect(onChange).not.toHaveBeenCalled()
  })
})

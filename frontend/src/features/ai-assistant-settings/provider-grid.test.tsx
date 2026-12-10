import type { ComponentType } from 'react'
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import type { ColDef } from 'ag-grid-community'
import i18n from '@/i18n'
import type { ModelProvider } from '@/features/ai-assistant-settings/contracts'
import type { ProviderRow } from '@/features/ai-assistant-settings/provider-choice-cell'
import { ProviderGrid } from '@/features/ai-assistant-settings/provider-grid'
import { providerGridNamespace, providerGridTexts } from '@/features/ai-assistant-settings/provider-grid-texts'

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
// The column choice is kept by the shared table's preferences; its own test is client-grid-columns-panel.test.tsx.
vi.mock('@/components/data-table/use-client-grid-columns', () => ({ useClientGridColumns: () => ({ loading: false, initialState: undefined, saveColumns: () => {} }) }))

// AG Grid stands in as a plain table that still runs the real value getters, formatters and cell renderers.
vi.mock('ag-grid-react', () => ({
  AgGridReact: ({ columnDefs, rowData }: { columnDefs: ColDef<ProviderRow>[]; rowData: ProviderRow[] }) => (
    <table>
      <tbody>
        {rowData.map((row) => (
          <tr key={row.tag} data-testid={`row-${row.tag}`}>
            {columnDefs.map((def) => {
              const Cell = def.cellRenderer as ComponentType<Record<string, unknown>> | undefined
              return (
                <td key={def.colId}>
                  {Cell ? (
                    <Cell data={row} {...def.cellRendererParams} />
                  ) : (
                    (def.valueFormatter as (p: { value: unknown; data: ProviderRow }) => string)({
                      value: (def.valueGetter as (p: { data: ProviderRow }) => unknown)({ data: row }),
                      data: row,
                    })
                  )}
                </td>
              )
            })}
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

const ROW_HEIGHT = 40

beforeEach(() => {
  // @dnd-kit's keyboard sensor orders the rows by their rect: jsdom has none, so the top follows the DOM order
  vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function (this: HTMLElement) {
    const index = Array.from(document.querySelectorAll('li')).indexOf(this as HTMLLIElement)
    const top = index === -1 ? 0 : index * ROW_HEIGHT
    return { width: 400, height: ROW_HEIGHT, top, bottom: top + ROW_HEIGHT, left: 0, right: 400, x: 0, y: top, toJSON: () => ({}) } as DOMRect
  })
})

afterEach(() => vi.restoreAllMocks())

describe('ProviderGrid', () => {
  it('shows speed, availability and prices of each provider, with a placeholder for what is missing', () => {
    render(<ProviderGrid providers={[fast, noSpeed]} speed="available" selected={[]} onChange={() => {}} />)

    const row = screen.getByTestId('row-fast')
    expect(row).toHaveTextContent('Fast Inc')
    expect(row).toHaveTextContent('420 ms')
    expect(row).toHaveTextContent('88.5 tok/s')
    expect(row).toHaveTextContent('99.5%')
    expect(row).toHaveTextContent('fp8')
    expect(row).toHaveTextContent('0,30 $')
    expect(screen.getByTestId('row-quiet')).toHaveTextContent('-')
  })

  it('has "Fastest at the moment" selected with no provider chosen, and goes back to it with one gesture', () => {
    const onChange = vi.fn()
    const { rerender } = render(<ProviderGrid providers={[fast]} speed="available" selected={[]} onChange={onChange} />)
    expect(screen.getByRole('radio', { name: 'Fastest at the moment' })).toBeChecked()

    rerender(<ProviderGrid providers={[fast, noSpeed]} speed="available" selected={['fast', 'quiet']} onChange={onChange} />)
    const fastest = screen.getByRole('radio', { name: 'Fastest at the moment' })
    expect(fastest).not.toBeChecked()
    fireEvent.click(fastest)
    expect(onChange).toHaveBeenCalledWith([])
  })

  it('adds a ticked provider at the end of the list and removes it when the tick is taken off', () => {
    const onChange = vi.fn()
    render(<ProviderGrid providers={[fast, noSpeed]} speed="available" selected={['quiet']} onChange={onChange} />)

    expect(screen.getByRole('checkbox', { name: 'Choose Quiet' })).toBeChecked()
    expect(screen.getByRole('checkbox', { name: 'Choose Fast Inc' })).not.toBeChecked()

    fireEvent.click(screen.getByRole('checkbox', { name: 'Choose Fast Inc' }))
    expect(onChange).toHaveBeenLastCalledWith(['quiet', 'fast'])
    fireEvent.click(screen.getByRole('checkbox', { name: 'Choose Quiet' }))
    expect(onChange).toHaveBeenLastCalledWith([])
  })

  it('numbers the chosen providers in order, and keeps one that is no longer in the grid with its identifier', () => {
    render(<ProviderGrid providers={[fast]} speed="available" selected={['gone/fp8', 'fast']} onChange={() => {}} />)

    const [first, second] = screen.getAllByRole('listitem')
    expect(first).toHaveTextContent('1.gone/fp8')
    expect(second).toHaveTextContent('2.Fast Inc')
  })

  it('moves a provider from the keyboard and takes one off the list', async () => {
    const onChange = vi.fn()
    render(<ProviderGrid providers={[fast, noSpeed]} speed="available" selected={['fast', 'quiet']} onChange={onChange} />)

    const [, secondHandle] = screen.getAllByRole('button', { name: 'Move provider' })
    secondHandle.focus()
    fireEvent.keyDown(secondHandle, { code: 'Space' })
    await new Promise((resolve) => setTimeout(resolve, 0))
    fireEvent.keyDown(document, { code: 'ArrowUp' })
    fireEvent.keyDown(document, { code: 'Space' })
    expect(onChange).toHaveBeenCalledWith(['quiet', 'fast'])

    fireEvent.click(screen.getByRole('button', { name: 'Remove Fast Inc from the list' }))
    expect(onChange).toHaveBeenLastCalledWith(['quiet'])
  })

  it('tells with a fixed text why a chosen provider may not be used, by name and not by colour', () => {
    const excluded = [{ tag: 'safe', name: 'Safe Co' }]
    const { rerender } = render(<ProviderGrid providers={[fast]} excluded={excluded} zdr speed="available" selected={['fast', 'safe', 'gone']} onChange={() => {}} />)

    const [first, second, third] = screen.getAllByRole('listitem')
    expect(first).not.toHaveTextContent('Not allowed')
    expect(second).toHaveTextContent('Safe Co')
    expect(second).toHaveTextContent('Not allowed by the data rules')
    expect(third).toHaveTextContent('gone')
    expect(third).toHaveTextContent('No longer available for this model')

    rerender(<ProviderGrid providers={[fast]} excluded={excluded} zdr={false} speed="available" selected={['safe']} onChange={() => {}} />)
    expect(screen.getByRole('listitem')).toHaveTextContent('Data policy cannot be verified: it may be excluded')
  })

  it('lets a flagged provider be moved and removed like any other', () => {
    const onChange = vi.fn()
    render(<ProviderGrid providers={[fast]} excluded={[{ tag: 'safe', name: 'Safe Co' }]} zdr speed="available" selected={['safe', 'fast']} onChange={onChange} />)

    fireEvent.click(screen.getByRole('button', { name: 'Remove Safe Co from the list' }))
    expect(onChange).toHaveBeenCalledWith(['fast'])
  })

  it('drops the notice by itself when the rules open again and the provider is allowed once more', () => {
    const safe: ModelProvider = { ...fast, name: 'Safe Co', tag: 'safe' }
    const { rerender } = render(<ProviderGrid providers={[]} excluded={[{ tag: 'safe', name: 'Safe Co' }]} zdr speed="available" selected={['safe']} onChange={() => {}} />)
    expect(screen.getByRole('listitem')).toHaveTextContent('Not allowed by the data rules')

    rerender(<ProviderGrid providers={[safe]} excluded={[]} zdr={false} speed="available" selected={['safe']} onChange={() => {}} />)
    expect(screen.getByRole('listitem')).not.toHaveTextContent('Not allowed')
    expect(screen.getByRole('listitem')).not.toHaveTextContent('may be excluded')
  })

  it('says with a fixed text when speed figures are missing', () => {
    const { rerender } = render(<ProviderGrid providers={[noSpeed]} speed="no_key" selected={[]} onChange={() => {}} />)
    expect(screen.getByRole('status')).toHaveTextContent('Latency and tokens per second appear only when an OpenRouter key is saved.')

    rerender(<ProviderGrid providers={[noSpeed]} speed="unavailable" selected={[]} onChange={() => {}} />)
    expect(screen.getByRole('status')).toHaveTextContent('OpenRouter did not send latency and tokens per second right now.')

    rerender(<ProviderGrid providers={[fast]} speed="available" selected={[]} onChange={() => {}} />)
    expect(screen.queryByRole('status')).toBeNull()
  })

  it('says so when no provider matches the criteria, and keeps the fastest option', () => {
    render(<ProviderGrid providers={[]} speed="available" selected={[]} onChange={() => {}} />)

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
        <ProviderGrid providers={[fast]} speed="available" selected={[]} onChange={() => {}} />
        <ProviderGrid providers={[fast]} speed="available" selected={[]} onChange={() => {}} />
      </>,
    )

    const [first, second] = screen.getAllByRole('radio', { name: 'Fastest at the moment' })
    expect(first.getAttribute('name')).not.toBe(second.getAttribute('name'))
  })

  it('ignores every control when disabled', () => {
    render(<ProviderGrid providers={[fast]} speed="available" selected={['fast']} onChange={() => {}} disabled />)

    expect(screen.getByRole('radio', { name: 'Fastest at the moment' })).toBeDisabled()
    expect(screen.getByRole('checkbox', { name: 'Choose Fast Inc' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Remove Fast Inc from the list' })).toBeDisabled()
  })
})

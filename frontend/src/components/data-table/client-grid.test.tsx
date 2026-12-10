import { describe, expect, it, vi } from 'vitest'
import { render } from '@testing-library/react'
import '@/i18n'
import { ClientGrid } from '@/components/data-table/client-grid'

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))

let lastProps: Record<string, unknown> = {}
vi.mock('ag-grid-react', () => ({
  AgGridReact: (props: Record<string, unknown>) => {
    lastProps = props
    return null
  },
}))

type Keydown = (event: { data?: { id: string }; event: KeyboardEvent }) => void

describe('ClientGrid', () => {
  const rows = [{ id: 'a' }]

  it('activates a row from the keyboard with Enter, like a click, and keeps cell focus', () => {
    const onRowActivate = vi.fn()
    render(<ClientGrid columnDefs={[]} getRowId={(row) => row.id} onRowActivate={onRowActivate} rowData={rows} />)

    const keydown = lastProps.onCellKeyDown as Keydown
    keydown({ data: rows[0], event: new KeyboardEvent('keydown', { key: 'ArrowDown' }) })
    expect(onRowActivate).not.toHaveBeenCalled()
    keydown({ data: rows[0], event: new KeyboardEvent('keydown', { key: 'Enter' }) })
    expect(onRowActivate).toHaveBeenCalledWith(rows[0])
    expect(lastProps.suppressCellFocus).toBe(false)
  })

  it('takes no cell focus when the rows are not interactive', () => {
    render(<ClientGrid columnDefs={[]} getRowId={(row) => row.id} rowData={rows} />)

    expect(lastProps.suppressCellFocus).toBe(true)
    expect(lastProps.onRowClicked).toBeUndefined()
  })

  it('with controls in the cells, takes cell focus and presses the control of the focused cell with Space or Enter, once', () => {
    const onPress = vi.fn()
    render(<ClientGrid columnDefs={[]} getRowId={(row) => row.id} interactiveCells rowData={rows} />)
    const cell = document.createElement('div')
    cell.setAttribute('role', 'gridcell')
    const control = cell.appendChild(document.createElement('button'))
    control.addEventListener('click', onPress)
    const press = (target: HTMLElement, key: string) => {
      const event = new KeyboardEvent('keydown', { key })
      Object.defineProperty(event, 'target', { value: target })
      ;(lastProps.onCellKeyDown as Keydown)({ data: rows[0], event })
    }

    expect(lastProps.suppressCellFocus).toBe(false)
    press(cell, 'ArrowDown')
    expect(onPress).not.toHaveBeenCalled()
    press(cell, ' ')
    press(cell, 'Enter')
    expect(onPress).toHaveBeenCalledTimes(2)
    // The browser already presses a control that holds the focus itself.
    press(control, ' ')
    expect(onPress).toHaveBeenCalledTimes(2)
  })
})

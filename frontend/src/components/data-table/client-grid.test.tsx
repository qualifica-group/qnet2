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

  describe('with a text field in a cell', () => {
    function setup() {
      render(<ClientGrid columnDefs={[]} getRowId={(row) => row.id} interactiveCells rowData={rows} />)
      const cell = document.createElement('div')
      cell.setAttribute('role', 'gridcell')
      cell.tabIndex = -1
      const field = cell.appendChild(document.createElement('input'))
      document.body.appendChild(cell)
      const keyEvent = (target: HTMLElement, key: string) => {
        const event = new KeyboardEvent('keydown', { key, cancelable: true })
        Object.defineProperty(event, 'target', { value: target })
        return event
      }
      const press = (target: HTMLElement, key: string) => (lastProps.onCellKeyDown as Keydown)({ data: rows[0], event: keyEvent(target, key) })
      const suppressed = (target: HTMLElement, key: string) =>
        ((lastProps.defaultColDef as { suppressKeyboardEvent: (params: { event: KeyboardEvent }) => boolean }).suppressKeyboardEvent)({ event: keyEvent(target, key) })
      return { cell, field, press, suppressed }
    }

    it('leaves the arrows, Home, End and the deletions to the text, and Tab, Enter and Esc to the grid', () => {
      const { cell, field, suppressed } = setup()

      for (const key of ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'Backspace', 'Delete', 'a']) expect(suppressed(field, key)).toBe(true)
      for (const key of ['Tab', 'Enter', 'Escape']) expect(suppressed(field, key)).toBe(false)
      // The cell itself keeps the navigation of the grid
      expect(suppressed(cell, 'ArrowDown')).toBe(false)
    })

    it('goes into the field with Enter or F2 on the cell, and back to the cell with Enter or Esc', () => {
      const { cell, field, press } = setup()

      press(cell, 'F2')
      expect(field).toHaveFocus()
      cell.focus()
      press(cell, 'Enter')
      expect(field).toHaveFocus()
      press(field, 'Escape')
      expect(cell).toHaveFocus()
      field.focus()
      press(field, 'Enter')
      expect(cell).toHaveFocus()
    })

    it('with full headers, lets every header break into lines and gives up the menu button, keeping the key defaults of the controls', () => {
      render(<ClientGrid columnDefs={[]} fullHeaders getRowId={(row) => row.id} interactiveCells rowData={rows} />)

      expect(lastProps.defaultColDef).toMatchObject({ wrapHeaderText: true, autoHeaderHeight: true, suppressHeaderMenuButton: true })
      expect(lastProps.defaultColDef).toHaveProperty('suppressKeyboardEvent')
    })

    it('does not touch the defaults of a grid without controls in its cells', () => {
      render(<ClientGrid columnDefs={[]} getRowId={(row) => row.id} rowData={rows} />)

      expect(lastProps.defaultColDef).toBeUndefined()
    })
  })
})

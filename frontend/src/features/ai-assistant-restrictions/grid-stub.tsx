import type { ComponentType } from 'react'
import type { ColDef } from 'ag-grid-community'

/**
 * Stands in for AG Grid in jsdom (no layout): a plain table that renders each row through the real
 * column definitions, cell renderers included. Test-only, shared by the two tabs' tests.
 */
export function GridStub({ rowData, columnDefs }: { rowData: Record<string, unknown>[]; columnDefs: ColDef[] }) {
  return (
    <table>
      <tbody>
        {rowData.map((row) => (
          <tr key={String(row.id)}>
            {columnDefs.map((column) => {
              const Renderer = column.cellRenderer as ComponentType<Record<string, unknown>> | undefined
              return (
                <td key={column.colId ?? column.field}>
                  {Renderer ? <Renderer data={row} {...column.cellRendererParams} /> : String((column.valueGetter as (params: { data: unknown }) => unknown)({ data: row }))}
                </td>
              )
            })}
          </tr>
        ))}
      </tbody>
    </table>
  )
}

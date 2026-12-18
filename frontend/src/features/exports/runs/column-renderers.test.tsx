import { beforeAll, describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import type { ICellRendererParams } from 'ag-grid-community'
import i18n from '@/i18n'
import { exportRunColumnRenderers } from '@/features/exports/runs/column-renderers'

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

function renderLabel(data: Record<string, unknown>) {
  const params = { value: data.label, data } as unknown as ICellRendererParams
  return render(<>{exportRunColumnRenderers.label?.(params)}</>)
}

describe('export run label cell', () => {
  it('shows the "New" badge on a completed, never downloaded run', () => {
    renderLabel({ label: 'Export Companies', is_new: true, error_message: null })

    expect(screen.getByText('Export Companies')).toBeInTheDocument()
    expect(screen.getByText('New')).toBeInTheDocument()
  })

  it('shows no badge once downloaded', () => {
    renderLabel({ label: 'Export Companies', is_new: false, error_message: null })

    expect(screen.queryByText('New')).not.toBeInTheDocument()
  })

  it('shows the reason of a failed run next to the name', () => {
    renderLabel({ label: 'Export Companies', is_new: false, error_message: 'The export could not be generated.' })

    expect(screen.getByText('The export could not be generated.')).toBeInTheDocument()
  })
})

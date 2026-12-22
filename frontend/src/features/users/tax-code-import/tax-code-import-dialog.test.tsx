import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { TaxCodeImportDialog } from '@/features/users/tax-code-import/tax-code-import-dialog'
import type { TaxCodeImportResult } from '@/features/users/tax-code-import/types'

/** Spec 0468 AC-006. */

const importMock = vi.fn()
vi.mock('@/features/users/tax-code-import/api', () => ({
  importUserTaxCodes: (...args: unknown[]) => importMock(...args),
}))
vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

function result(overrides: Partial<TaxCodeImportResult> = {}): TaxCodeImportResult {
  return {
    applied: false,
    summary: { rows: 3, added: 1, replaced: 1, unchanged: 0, skipped: 1 },
    changes: [
      { row: 2, user_id: 7, name: 'Mario Rossi', old: null, new: 'NEWCODE1' },
      { row: 3, user_id: 8, name: 'Luigia Verdi', old: 'OLDCODE', new: 'NEWCODE2' },
    ],
    issues: [{ row: 4, user_id: '9', name: 'Anna Neri', message: 'Tax code not valid.' }],
    ...overrides,
  }
}

const onApplied = vi.fn()
const onOpenChange = vi.fn()

function renderAndChooseFile() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <TaxCodeImportDialog open onOpenChange={onOpenChange} onApplied={onApplied} />
    </QueryClientProvider>,
  )
  fireEvent.change(screen.getByLabelText('File (csv, txt or xlsx)'), {
    target: { files: [new File(['x'], 'codes.csv', { type: 'text/csv' })] },
  })
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  importMock.mockReset()
  onApplied.mockReset()
  onOpenChange.mockReset()
})

describe('TaxCodeImportDialog', () => {
  it('previews the file, then writes it on confirm', async () => {
    importMock.mockResolvedValueOnce(result()).mockResolvedValueOnce(result({ applied: true }))
    renderAndChooseFile()

    const changes = await screen.findByRole('table', { name: '2 tax codes to save' })
    expect(within(changes).getByRole('row', { name: 'Luigia Verdi (8) OLDCODE NEWCODE2' })).toBeInTheDocument()
    expect(screen.getByRole('row', { name: '4 Anna Neri (9) Tax code not valid.' })).toBeInTheDocument()
    expect(importMock).toHaveBeenLastCalledWith(expect.any(File), true)
    expect(onApplied).not.toHaveBeenCalled()

    fireEvent.click(screen.getByRole('button', { name: 'Confirm' }))

    await waitFor(() => expect(onApplied).toHaveBeenCalledTimes(1))
    expect(importMock).toHaveBeenLastCalledWith(expect.any(File), false)
    expect(onOpenChange).toHaveBeenCalledWith(false)
  })

  it('keeps confirm off when there is nothing to save', async () => {
    importMock.mockResolvedValue(result({ changes: [], issues: [] }))
    renderAndChooseFile()

    expect(await screen.findByText('No tax code to save.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Confirm' })).toBeDisabled()
  })

  it('shows why a file is refused', async () => {
    importMock.mockRejectedValue({
      isAxiosError: true,
      response: { data: { message: 'Invalid', errors: { file: ['Columns missing from the file: Codice fiscale.'] } } },
    })
    renderAndChooseFile()

    expect(await screen.findByRole('alert')).toHaveTextContent('Columns missing from the file: Codice fiscale.')
    expect(screen.getByRole('button', { name: 'Confirm' })).toBeDisabled()
  })
})

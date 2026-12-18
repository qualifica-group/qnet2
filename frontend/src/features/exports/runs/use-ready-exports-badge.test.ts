// @vitest-environment jsdom
import { beforeAll, describe, expect, it, vi } from 'vitest'
import { renderHook } from '@testing-library/react'
import i18n from '@/i18n'
import { useReadyExportsBadge } from '@/features/exports/runs/use-ready-exports-badge'

const summary = vi.hoisted(() => ({ data: undefined as { processing: number; ready: number } | undefined }))
vi.mock('@/features/exports/runs/use-export-runs-summary', () => ({
  useExportRunsSummary: () => summary,
}))

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

describe('useReadyExportsBadge', () => {
  it('has no label while there is nothing ready', () => {
    summary.data = { processing: 2, ready: 0 }

    const { result } = renderHook(() => useReadyExportsBadge())

    expect(result.current.label).toBeNull()
  })

  it('shows the ready count with an exact accessible label', () => {
    summary.data = { processing: 0, ready: 142 }

    const { result } = renderHook(() => useReadyExportsBadge())

    expect(result.current.label).toBe('99+')
    expect(result.current.ariaLabel).toBe('142 exports ready to download')
  })
})

import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { aiAssistantAdvanced as en } from '@/i18n/locales/en-ai-assistant-advanced'
import { SurfaceSwitches } from '@/features/ai-assistant-advanced/surface-switches'

describe('SurfaceSwitches', () => {
  beforeAll(async () => {
    i18n.addResourceBundle('en', 'aiAssistantAdvanced', en, true, true)
    await i18n.changeLanguage('en')
  })

  it('shows both switches and reports the new pair when one is turned', () => {
    const onChange = vi.fn()
    render(<SurfaceSwitches values={{ floating_enabled: true, page_enabled: false }} onChange={onChange} />)

    expect(screen.getByRole('switch', { name: 'Floating window' })).toBeChecked()
    expect(screen.getByRole('switch', { name: 'Assistant page' })).not.toBeChecked()

    fireEvent.click(screen.getByRole('switch', { name: 'Assistant page' }))
    expect(onChange).toHaveBeenCalledWith({ floating_enabled: true, page_enabled: true })
  })

  it('cannot be turned while saving', () => {
    render(<SurfaceSwitches values={{ floating_enabled: true, page_enabled: true }} onChange={vi.fn()} disabled />)

    expect(screen.getByRole('switch', { name: 'Floating window' })).toBeDisabled()
  })
})

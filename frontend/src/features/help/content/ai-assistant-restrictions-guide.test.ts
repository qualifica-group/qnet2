import { describe, expect, it } from 'vitest'
import en from './en/ai-assistant-restrictions'
import it_ from './it/ai-assistant-restrictions'

/** Spec 0457, AC-010: the guide (page, Groups and People tabs) names the labels of the shipped screen, in both languages. */
const REQUIRED = {
  it: ['Gruppi', 'Vieta lettura', 'Vieta inserimento', 'Vieta modifica', 'Vieta cancellazione', 'Salva', 'bloccate', 'super-admin', 'Persone', 'Impostato per la persona', 'Torna al gruppo', 'Solo impostazioni proprie', 'Cerca per nome'],
  en: ['Groups', 'Forbid reading', 'Forbid creating', 'Forbid editing', 'Forbid deleting', 'Save', 'locked', 'super-admin', 'People', 'Set for the person', 'Back to group', 'Only own settings', 'Search by name'],
} as const

describe('AI permissions guide', () => {
  it.each([
    ['it', it_],
    ['en', en],
  ] as const)('%s: names the labels of the screen', (locale, guide) => {
    const text = JSON.stringify(guide)
    for (const label of REQUIRED[locale]) {
      expect(text, label).toContain(label)
    }
  })
})

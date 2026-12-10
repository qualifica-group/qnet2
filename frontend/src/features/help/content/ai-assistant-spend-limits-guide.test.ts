import { describe, expect, it } from 'vitest'
import en from './en/ai-assistant-spend-limits'
import it_ from './it/ai-assistant-spend-limits'

/** Spec 0458: the guide names the labels of the spend limits page and the four texts a person reads at a limit, in both languages. */
const REQUIRED = {
  it: ['Limiti di spesa AI', 'Azienda', 'Funzioni', 'Persone', 'Azzera ora', 'Salva', 'Limite di spesa di tutta l\'azienda', 'Limite di spesa per ogni persona', 'giornaliero', 'settimanale', 'mensile', 'ora italiana', 'super-admin', 'Hai raggiunto il tuo limite di spesa dell\'assistente.', 'ha raggiunto il limite di spesa dell\'assistente.', 'L\'assistente non è disponibile per te.'],
  en: ['AI spend limits', 'Company', 'Functions', 'People', 'Reset now', 'Save', 'Spend limit for the whole company', 'Spend limit for each person', 'daily', 'weekly', 'monthly', 'Italian time', 'super-admin', 'You have reached your assistant spend limit.', 'has reached the assistant spend limit.', 'The assistant is not available for you.'],
} as const

describe('AI spend limits guide', () => {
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

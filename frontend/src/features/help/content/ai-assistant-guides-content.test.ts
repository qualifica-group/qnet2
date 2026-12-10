import { describe, expect, it } from 'vitest'
import enCosts from './en/ai-assistant-costs'
import enSettings from './en/ai-assistant-settings'
import itCosts from './it/ai-assistant-costs'
import itSettings from './it/ai-assistant-settings'

const text = (guide: unknown) => JSON.stringify(guide)

/** Phrases that described screens which no longer exist; the guides must not bring them back. */
const STALE: Record<'it' | 'en', string[]> = {
  it: ['Annulla la rimozione', 'Lascia il campo vuoto per mantenere', 'Le riserve usano il loro livello predefinito', 'un radar', 'solo testo', 'Sposta più in alto', 'Aggiungi una riserva', 'Togli dalle riserve', 'Fornitore preferito**', 'Imposta i prezzi di', 'Anthropic e OpenAI: i prezzi', 'ha bisogno dei suoi prezzi', 'prezzi per modello salvati', 'Tetto di spesa', 'tetti di spesa', 'Mese corrente e tetti', 'Azioni al massimo in un gruppo'],
  en: ['Cancel the removal', 'Leave the field empty to keep', 'The fallbacks use their own default level', 'A radar', 'text only', 'Move up', 'Add a fallback', 'Remove from the fallbacks', 'Preferred provider**', 'Set the prices of', 'Anthropic and OpenAI: prices', 'needs its own prices', 'prices per model saved', 'Spend cap', 'spend caps', 'Current month and caps', 'Most actions in one group'],
}

/** What the merged screens show and the guides must name (glossary terms and labels of the shipped interface). */
const REQUIRED = {
  it: {
    settings: ['Applica la chiave', 'Rimuovi la chiave', 'Colonne', 'Rilascio', 'Uscita', 'Limiti di spesa AI', 'Catena dei modelli', 'Modello di riserva', 'Livello di ragionamento', 'Aggiungi un modello', 'Trascina per cambiare l\'ordine', 'Il più veloce al momento', 'tastiera', 'Prezzo non disponibile', 'Risultati della ricerca nelle guide', 'Caratteri dei risultati della ricerca nelle guide', 'Quando chiedere conferma', 'Blocco di sicurezza', 'Nell\'ultima ora'],
    costs: ['rosa', 'Periodo precedente', 'Totale', 'movimento ridotto'],
  },
  en: {
    settings: ['Apply the key', 'Remove the key', 'Columns', 'Released', 'Output', 'AI spend limits', 'Model chain', 'Reserve model', 'Reasoning level', 'Add a model', 'Drag to change the order', 'Fastest at the moment', 'keyboard', 'Price not available', 'Results of the search in the guides', 'Characters of the search results in the guides', 'When to ask for confirmation', 'Safety block', 'In the last hour'],
    costs: ['rose', 'Previous period', 'Total', 'reduced motion'],
  },
}

describe('AI assistant guides follow the merged screens', () => {
  it.each([
    ['it', text(itSettings) + text(itCosts)],
    ['en', text(enSettings) + text(enCosts)],
  ] as const)('%s: no text of a removed screen', (locale, content) => {
    for (const phrase of STALE[locale]) {
      expect(content, phrase).not.toContain(phrase)
    }
  })

  it.each([
    ['it', itSettings, itCosts],
    ['en', enSettings, enCosts],
  ] as const)('%s: names the labels and the glossary terms of the merged screens', (locale, settings, costs) => {
    for (const phrase of REQUIRED[locale].settings) {
      expect(text(settings), phrase).toContain(phrase)
    }
    for (const phrase of REQUIRED[locale].costs) {
      expect(text(costs), phrase).toContain(phrase)
    }
  })
})

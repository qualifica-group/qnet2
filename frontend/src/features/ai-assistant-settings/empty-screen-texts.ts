/** Translations of the "Empty screen" settings section (ticket 10); the namespace is registered with the settings page. */
export const EMPTY_SCREEN_NAMESPACE = 'aiAssistantEmptyScreen'

export const aiAssistantEmptyScreenIt = {
  title: 'Schermata vuota',
  description: 'Testo e tre suggerimenti che la chat mostra all\'apertura di una conversazione nuova, per lingua.',
  language: { it: 'Italiano', en: 'Inglese' },
  text: 'Testo',
  suggestion: 'Suggerimento {{number}}',
  suggestionRoles: 'Il primo è di lettura, il secondo di scrittura, il terzo di guida.',
  counter: '{{count}} / {{max}}',
  validation: {
    required: 'Campo obbligatorio.',
    max: 'Al massimo {{max}} caratteri.',
  },
  actions: { save: 'Salva', saving: 'Salvataggio...' },
}

export const aiAssistantEmptyScreenEn: typeof aiAssistantEmptyScreenIt = {
  title: 'Empty screen',
  description: 'Text and three suggestions the chat shows when a new conversation opens, per language.',
  language: { it: 'Italian', en: 'English' },
  text: 'Text',
  suggestion: 'Suggestion {{number}}',
  suggestionRoles: 'The first is a read, the second a write, the third a how-to.',
  counter: '{{count}} / {{max}}',
  validation: {
    required: 'Required field.',
    max: 'At most {{max}} characters.',
  },
  actions: { save: 'Save', saving: 'Saving...' },
}

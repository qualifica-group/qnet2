import { fallbackListTexts } from '@/features/ai-assistant-settings/fallback-list-texts'

/** Translations of the "fallbacks" section of the settings page (Italian, namespace `aiAssistantSettings`). */
export const fallbacksSection = {
  fallbacks: {
    title: 'Modelli di riserva',
    description: 'Modelli a cui passare quando il principale non risponde.',
    pickTitle: 'Scegli un modello di riserva',
    pickRefused: { main: 'Il modello principale non può essere anche una riserva.', present: 'Questo modello è già tra le riserve.' },
    pickClose: 'Chiudi',
  },
  fallbackList: fallbackListTexts.it,
}

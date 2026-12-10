import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "reasoning" section of the settings page (Italian, namespace `aiAssistantSettings`). */
export const reasoningSection = {
  reasoning: {
    title: 'Livello di ragionamento',
    description: 'Quanto ragiona il modello principale prima di rispondere.',
    loadError: 'Non è stato possibile caricare i livelli del modello.',
    retry: 'Riprova',
    unsupported: 'Il modello principale non ha livelli di ragionamento.',
  },
  reasoningLevel: reasoningLevelLocales.it,
}

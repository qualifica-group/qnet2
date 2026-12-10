import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "reasoning" section of the settings page (Italian, namespace `aiAssistantSettings`). */
export const reasoningSection = {
  reasoning: {
    title: 'Livello di ragionamento',
    description: 'Quanto ragiona il modello principale prima di rispondere.',
    unsupported: 'Il modello principale non ha livelli di ragionamento.',
  },
  reasoningLevel: reasoningLevelLocales.it,
}

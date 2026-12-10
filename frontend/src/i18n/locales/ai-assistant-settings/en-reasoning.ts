import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "reasoning" section of the settings page (English, namespace `aiAssistantSettings`). */
export const reasoningSection = {
  reasoning: {
    title: 'Reasoning level',
    description: 'How much the main model reasons before answering.',
    unsupported: 'The main model takes no reasoning level.',
  },
  reasoningLevel: reasoningLevelLocales.en,
}

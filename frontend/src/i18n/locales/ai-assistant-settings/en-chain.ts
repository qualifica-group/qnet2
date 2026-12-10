import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "chain" section of the settings page (English, namespace `aiAssistantSettings`); the texts of the panel are in `aiAssistantChain`. */
export const chainSection = {
  chain: {
    title: 'Models',
    description: 'The chain of models: the main one and the fallbacks, each with its own reasoning level and provider. To add a model, pick a family first, then a model: only models with tool calling and text output are listed; prices are in dollars per million tokens.',
    pickTitle: 'Pick a model to add',
    pickClose: 'Close',
  },
  reasoningLevel: reasoningLevelLocales.en,
}

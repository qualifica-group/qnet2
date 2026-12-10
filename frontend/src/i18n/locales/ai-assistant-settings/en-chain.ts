import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "chain" section of the settings page (English, namespace `aiAssistantSettings`). */
export const chainSection = {
  chain: {
    title: 'Models',
    description: 'The chain of models: the main one and the fallbacks, each with its own reasoning level and provider. To add a model, pick a family first, then a model: only models with tool calling and text output are listed; prices are in dollars per million tokens.',
    pickTitle: 'Pick a model to add',
    pickClose: 'Close',
    panel: {
      title: 'Models',
      hint: 'The assistant tries the models in the order below: the first is the main model, the others are fallbacks. A fallback takes over only if the model before it is unavailable (temporary service error). Drag the handle to change the order: moving a fallback to the first position makes it the main model.',
      count: '{{count}} of {{max}}',
      main: 'Main',
      reserve: 'Fallback {{position}}',
      dragHandle: 'Drag to change the order',
      level: 'Reasoning level of {{name}}',
      levelDefault: 'default',
      levelPlaceholder: 'Default',
      provider: 'Provider of {{name}}',
      providerFastest: 'Fastest at the moment',
      providerMore: '{{name}} +{{count}}',
      providerLoading: 'Loading the providers...',
      providerLoadError: 'The providers could not be loaded.',
      remove: 'Remove {{name}} from the chain',
      add: 'Add a model',
      full: 'You have reached the maximum of {{max}} models.',
      unknown: 'not in the catalog',
      pickRefused: {
        present: 'This model is already in the chain.',
        full: 'You have reached the maximum of {{max}} models.',
      },
    },
  },
  reasoningLevel: reasoningLevelLocales.en,
}

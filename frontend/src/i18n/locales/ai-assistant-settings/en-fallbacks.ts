import { fallbackListTexts } from '@/features/ai-assistant-settings/fallback-list-texts'

/** Translations of the "fallbacks" section of the settings page (English, namespace `aiAssistantSettings`). */
export const fallbacksSection = {
  fallbacks: {
    title: 'Fallback models',
    description: 'Models to switch to when the main one does not answer.',
    pickTitle: 'Choose a fallback model',
    pickRefused: { main: 'The main model cannot also be a reserve.', present: 'This model is already a reserve.' },
    pickClose: 'Close',
  },
  fallbackList: fallbackListTexts.en,
}

import { commonSection } from '@/i18n/locales/ai-assistant-settings/it-common'
import { generalSection } from '@/i18n/locales/ai-assistant-settings/it-general'
import { serviceSection } from '@/i18n/locales/ai-assistant-settings/it-service'
import { modelSection } from '@/i18n/locales/ai-assistant-settings/it-model'
import { routingSection } from '@/i18n/locales/ai-assistant-settings/it-routing'
import { instructionsSection } from '@/i18n/locales/ai-assistant-settings/it-instructions'
import { fallbacksSection } from '@/i18n/locales/ai-assistant-settings/it-fallbacks'
import { reasoningSection } from '@/i18n/locales/ai-assistant-settings/it-reasoning'
import { providerSection } from '@/i18n/locales/ai-assistant-settings/it-provider'
import { empty_screenSection } from '@/i18n/locales/ai-assistant-settings/it-empty-screen'
import { writesSection } from '@/i18n/locales/ai-assistant-settings/it-writes'
import { advancedSection } from '@/i18n/locales/ai-assistant-settings/it-advanced'

/** Traduzioni italiane (namespace `aiAssistantSettings`, spec 0433, ticket 03): "AI assistant settings" page (super-admin), one file per section in `ai-assistant-settings/`. */
export const aiAssistantSettings = {
  ...commonSection,
  ...generalSection,
  ...serviceSection,
  ...modelSection,
  ...routingSection,
  ...instructionsSection,
  ...fallbacksSection,
  ...reasoningSection,
  ...providerSection,
  ...empty_screenSection,
  ...writesSection,
  ...advancedSection,
}

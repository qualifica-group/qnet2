import { commonSection } from '@/i18n/locales/ai-assistant-settings/en-common'
import { generalSection } from '@/i18n/locales/ai-assistant-settings/en-general'
import { serviceSection } from '@/i18n/locales/ai-assistant-settings/en-service'
import { chainSection } from '@/i18n/locales/ai-assistant-settings/en-chain'
import { routingSection } from '@/i18n/locales/ai-assistant-settings/en-routing'
import { empty_screenSection } from '@/i18n/locales/ai-assistant-settings/en-empty-screen'
import { writesSection } from '@/i18n/locales/ai-assistant-settings/en-writes'
import { advancedSection } from '@/i18n/locales/ai-assistant-settings/en-advanced'

/** English translations (namespace `aiAssistantSettings`, spec 0433, ticket 03): "AI assistant settings" page (super-admin), one file per section in `ai-assistant-settings/`. */
export const aiAssistantSettings = {
  ...commonSection,
  ...generalSection,
  ...serviceSection,
  ...chainSection,
  ...routingSection,
  ...empty_screenSection,
  ...writesSection,
  ...advancedSection,
}

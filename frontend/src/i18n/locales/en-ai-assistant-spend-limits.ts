import { commonSection } from '@/i18n/locales/ai-assistant-spend-limits/en-common'
import { companySection } from '@/i18n/locales/ai-assistant-spend-limits/en-company'
import { functionsSection } from '@/i18n/locales/ai-assistant-spend-limits/en-functions'
import { usersSection } from '@/i18n/locales/ai-assistant-spend-limits/en-users'

/** English translations (namespace `aiAssistantSpendLimits`, spec 0458): "AI spend limits" page (super-admin), one file per tab in `ai-assistant-spend-limits/`. */
export const aiAssistantSpendLimits = {
  ...commonSection,
  ...companySection,
  ...functionsSection,
  ...usersSection,
}

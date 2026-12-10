import { useTranslation } from 'react-i18next'
import { PageHeader } from '@/components/page-header'
import { Skeleton } from '@/components/ui/skeleton'
import { useAiAssistantSettings } from '@/features/ai-assistant-settings/hooks'
import { DirtySectionsProvider } from '@/features/ai-assistant-settings/sections/dirty-sections-provider'
import { SETTINGS_SECTIONS } from '@/features/ai-assistant-settings/sections/registry'

/**
 * "AI assistant settings" page (spec 0433, ticket 03; super-admin only: the route sits behind the role
 * guard and the backend enforces the same rule). Each section is a card with its own form and its own
 * Save button. The browser never calls OpenRouter: models and providers come from QNET2.
 */
export default function AiAssistantSettingsPage() {
  const { t, i18n } = useTranslation('aiAssistantSettings')
  const { data, isLoading, isError } = useAiAssistantSettings()

  return (
    <div className="flex flex-1 flex-col gap-4">
      <PageHeader />
      {isLoading ? (
        <Skeleton className="h-64 w-full" aria-busy="true" />
      ) : isError || !data ? (
        <p role="alert" className="text-sm text-destructive">{t('loadError')}</p>
      ) : (
        <DirtySectionsProvider>
          <div className="flex flex-col gap-3">
            {SETTINGS_SECTIONS.map((section) => section.render(data.sections))}
            <p className="text-xs text-muted-foreground">
              {data.updated_by && data.updated_at
                ? t('lastUpdate', { name: data.updated_by.name, date: new Date(data.updated_at).toLocaleString(i18n.language) })
                : t('neverUpdated')}
            </p>
          </div>
        </DirtySectionsProvider>
      )}
    </div>
  )
}

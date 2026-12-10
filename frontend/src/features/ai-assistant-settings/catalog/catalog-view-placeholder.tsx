import { useTranslation } from 'react-i18next'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'

/** Stands in for a service whose catalog view is not built yet (Anthropic and OpenAI, filled by their own tickets). */
export function CatalogViewPlaceholder({ service }: CatalogViewProps) {
  const { t } = useTranslation('aiAssistantCatalog')

  return <p className="text-sm text-muted-foreground">{t(`placeholder.${service}`)}</p>
}

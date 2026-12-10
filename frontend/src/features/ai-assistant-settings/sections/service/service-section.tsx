import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'

/**
 * Service and keys. Placeholder: for now it only tells whether the server holds the OpenRouter key
 * (the value never reaches the browser); the ticket that owns the section replaces it with the keys.
 */
export const ServiceSection: SectionComponent<'service'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')

  return (
    <Card className="gap-2 p-3">
      <CardHeader className="p-0">
        <CardTitle className="text-base">{t('service.title')}</CardTitle>
      </CardHeader>
      <CardContent className="flex flex-wrap items-center gap-2 p-0 text-sm">
        <span className="font-medium">{t('service.keyLabel')}</span>
        <Badge variant={data.openrouter_key_present ? 'default' : 'destructive'}>
          {t(data.openrouter_key_present ? 'service.keyPresent' : 'service.keyMissing')}
        </Badge>
        <span className="text-xs text-muted-foreground">{t('service.keyHint')}</span>
      </CardContent>
    </Card>
  )
}

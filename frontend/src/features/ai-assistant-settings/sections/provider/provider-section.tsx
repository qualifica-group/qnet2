import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { useController } from 'react-hook-form'
import { Skeleton } from '@/components/ui/skeleton'
import { useProviderCatalog } from '@/features/ai-assistant-settings/hooks'
import { ProviderGrid } from '@/features/ai-assistant-settings/provider-grid'
import {
  providerSchema,
  toProviderPayload,
  toProviderValues,
  type ProviderFormValues,
} from '@/features/ai-assistant-settings/sections/provider/provider-form'
import type { ProviderSectionData } from '@/features/ai-assistant-settings/sections/provider/types'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

function ProviderForm({ data }: { data: ProviderSectionData }) {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'provider', ProviderFormValues>({
    section: 'provider',
    resolver: zodResolver(providerSchema),
    defaultValues: toProviderValues(data),
    toValues: toProviderValues,
    toPayload: toProviderPayload,
  })
  const { field } = useController({ control: form.control, name: 'preferred_provider' })
  const isOpenRouter = data.service === 'openrouter'
  const { data: catalog, isLoading, isError } = useProviderCatalog(data.model_id, data.zdr, data.data_collection, isOpenRouter)

  return (
    <SectionForm form={form} onSubmit={onSubmit} isPending={isPending} title={t('provider.title')} description={t('provider.description')}>
      {!isOpenRouter ? (
        <p className="text-sm text-muted-foreground">{t('provider.otherService')}</p>
      ) : isLoading ? (
        <Skeleton className="h-20 w-full" aria-busy="true" aria-label={t('provider.loading')} />
      ) : isError || !catalog ? (
        <p role="alert" className="text-sm text-destructive">{t('provider.loadError')}</p>
      ) : (
        <ProviderGrid providers={catalog.items} speed={catalog.speed} preferred={field.value} onChange={field.onChange} />
      )}
    </SectionForm>
  )
}

/** The provider the main model prefers; remounted when the saved preference or model changes, so the form follows the server. */
export const ProviderSection: SectionComponent<'provider'> = ({ data }) => (
  <ProviderForm key={`${data.model_id}|${data.preferred_provider ?? ''}`} data={data} />
)

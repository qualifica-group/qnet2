import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { Card, CardHeader, CardTitle } from '@/components/ui/card'
import { OperatingParametersForm } from '@/features/ai-assistant-advanced/operating-parameters-form'
import { SurfaceSwitches } from '@/features/ai-assistant-advanced/surface-switches'
import type { OperatingParameterChanges } from '@/features/ai-assistant-advanced/contracts'
import { useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'
import { validationErrors } from '@/features/ai-assistant-settings/validation-errors'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import type { AdvancedSectionData } from '@/features/ai-assistant-settings/sections/advanced/types'

/** Key the server reports a combination the queue cannot carry under (parameters are reported under their own name). */
const QUEUE_ERROR_KEY = 'queue'

function AdvancedBody({ data }: { data: AdvancedSectionData }) {
  const { t } = useTranslation('aiAssistantAdvanced')
  const update = useUpdateAiAssistantSettingsSection('advanced')
  const [surfaces, setSurfaces] = useState(data.surfaces)
  const [errors, setErrors] = useState<Record<string, string>>({})

  function save(changes: OperatingParameterChanges) {
    setErrors({})
    update.mutate(
      { parameters: changes, ...surfaces },
      {
        onSuccess: () => toast.success(t('saved')),
        onError: (error) => {
          const found = validationErrors(error)
          setErrors(found)
          if (Object.keys(found).length === 0) toast.error(t('saveError'))
        },
      },
    )
  }

  return (
    <Card role="region" aria-labelledby="ai-advanced-title" className="gap-3 p-3">
      <CardHeader className="p-0">
        <CardTitle id="ai-advanced-title" className="text-base">
          {t('title')}
        </CardTitle>
      </CardHeader>
      <SurfaceSwitches values={surfaces} onChange={setSurfaces} disabled={update.isPending} />
      {errors[QUEUE_ERROR_KEY] ? (
        <p role="alert" className="text-sm text-destructive">
          {errors[QUEUE_ERROR_KEY]}
        </p>
      ) : null}
      <OperatingParametersForm parameters={data.parameters} saving={update.isPending} onSave={save} serverErrors={errors} />
    </Card>
  )
}

/** Surface switches and operating parameters, drawn from the definitions the API lists. Remounted (`key`) whenever the saved data change, so no draft outlives a save: same rule as the instructions editor. */
export const AdvancedSection: SectionComponent<'advanced'> = ({ data }) => (
  <AdvancedBody key={JSON.stringify(data)} data={data} />
)

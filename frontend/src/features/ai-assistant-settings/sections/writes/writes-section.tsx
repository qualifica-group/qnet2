import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useState } from 'react'
import { useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'
import { validationErrors } from '@/features/ai-assistant-settings/validation-errors'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { WritePolicySection, type WritePolicySaveError } from '@/features/ai-assistant-writes/write-policy-section'

/** The server names its refusal by key (`invalid`, `above_ceiling`); anything else is a failed save. */
function refusalOf(error: unknown): WritePolicySaveError {
  const keys = Object.keys(validationErrors(error))
  return keys.includes('above_ceiling') ? 'above_ceiling' : keys.includes('invalid') ? 'invalid' : 'generic'
}

/** Thresholds and limits of the writes of the assistant, under the ceilings of the connector. */
export const WritesSection: SectionComponent<'writes'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const update = useUpdateAiAssistantSettingsSection('writes')
  const [saveError, setSaveError] = useState<WritePolicySaveError>(null)

  return (
    <WritePolicySection
      // The form starts from the policy it is given: a new policy from the server remounts it; new ceilings alone only update the checks
      key={JSON.stringify(data.policy)}
      view={data}
      isSaving={update.isPending}
      saveError={saveError}
      onSave={(policy) => {
        setSaveError(null)
        update.mutate(policy, {
          onSuccess: () => toast.success(t('saved')),
          onError: (error) => setSaveError(refusalOf(error)),
        })
      }}
    />
  )
}

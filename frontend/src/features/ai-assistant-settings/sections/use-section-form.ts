import { useForm, type DefaultValues, type FieldValues, type Path, type Resolver } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { applyServerValidationErrors } from '@/features/auth/form-errors'
import { useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'
import type { AiSettingsSectionKey, AiSettingsSections } from '@/features/ai-assistant-settings/types'

interface UseSectionFormOptions<K extends AiSettingsSectionKey, TValues extends FieldValues> {
  section: K
  resolver: Resolver<TValues>
  /** Form values of the data the section was loaded with; its keys are the fields the server can reject. */
  defaultValues: TValues
  /** Same mapping, to refill the form with the data the server answers after a save. */
  toValues: (data: AiSettingsSections[K]) => TValues
  toPayload: (values: TValues) => object
}

/** Form of one settings section: validates it, saves only that section and shows the outcome. */
export function useSectionForm<K extends AiSettingsSectionKey, TValues extends FieldValues>({
  section,
  resolver,
  defaultValues,
  toValues,
  toPayload,
}: UseSectionFormOptions<K, TValues>) {
  const { t } = useTranslation('aiAssistantSettings')
  const update = useUpdateAiAssistantSettingsSection(section)
  const form = useForm<TValues>({ resolver, defaultValues: defaultValues as DefaultValues<TValues> })

  const onSubmit = form.handleSubmit((values) => {
    update.mutate(toPayload(values), {
      onSuccess: (saved) => {
        form.reset(toValues(saved.sections[section]))
        toast.success(t('saved'))
      },
      onError: (error) => {
        if (!applyServerValidationErrors(error, form.setError, Object.keys(defaultValues) as Path<TValues>[])) {
          toast.error(t('saveError'))
        }
      },
    })
  })

  return { form, onSubmit, isPending: update.isPending }
}

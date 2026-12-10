import { useEffect } from 'react'
import { useForm, type DefaultValues, type FieldValues, type Path, type Resolver, type UseFormReturn } from 'react-hook-form'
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
  /** `dirty` says which fields the person changed: a payload may leave out the rest. */
  toPayload: (values: TValues, dirty: UseFormReturn<TValues>['formState']['dirtyFields']) => object
  /** A section that shows its own refusals (e.g. one per list position) takes the error first: true means handled. */
  onRefused?: (error: unknown) => boolean
  /** Reports the unsaved state of the form to the page, as `onDirtyChange` of the other forms. */
  onDirtyChange?: (dirty: boolean) => void
  /** Runs after a saved section has refilled the form. */
  onSaved?: () => void
  /** A section without its own Save button: it saves at each change and a refused save puts the control back to the saved value. */
  autoSave?: boolean
}

/**
 * A section form starts from the data it was mounted with. When the server data change afterwards (another
 * section changed them, another admin saved, a refetch) an untouched form follows them; a form with unsaved
 * changes keeps them, and its next save sends only the fields it changed.
 */
export function useFollowServerValues<TValues extends FieldValues>(form: UseFormReturn<TValues>, serverValues: TValues) {
  const { isDirty } = form.formState
  const snapshot = JSON.stringify(serverValues)

  useEffect(() => {
    if (!isDirty) form.reset(JSON.parse(snapshot) as TValues)
  }, [form, isDirty, snapshot])
}

/** Form of one settings section: validates it, saves only that section and shows the outcome. */
export function useSectionForm<K extends AiSettingsSectionKey, TValues extends FieldValues>({
  section,
  resolver,
  defaultValues,
  toValues,
  toPayload,
  onRefused,
  onDirtyChange,
  onSaved,
  autoSave = false,
}: UseSectionFormOptions<K, TValues>) {
  const { t } = useTranslation('aiAssistantSettings')
  const update = useUpdateAiAssistantSettingsSection(section)
  const form = useForm<TValues>({ resolver, defaultValues: defaultValues as DefaultValues<TValues> })

  useFollowServerValues(form, defaultValues)
  const { dirtyFields, isDirty, isSubmitting } = form.formState

  useEffect(() => {
    onDirtyChange?.(isDirty)
  }, [isDirty, onDirtyChange])

  const onSubmit = form.handleSubmit((values) => {
    update.mutate(toPayload(values, dirtyFields), {
      onSuccess: (saved) => {
        form.reset(toValues(saved.sections[section]))
        onSaved?.()
        toast.success(t('saved'))
      },
      onError: (error) => {
        if (autoSave) {
          form.reset(defaultValues)
          toast.error(t('saveError'))
          return
        }
        if (onRefused?.(error)) return
        if (!applyServerValidationErrors(error, form.setError, Object.keys(defaultValues) as Path<TValues>[])) {
          toast.error(t('saveError'))
        }
      },
    })
  })

  // Locked from the click: the validation is asynchronous and the mutation starts after it
  return { form, onSubmit, isPending: update.isPending || isSubmitting }
}

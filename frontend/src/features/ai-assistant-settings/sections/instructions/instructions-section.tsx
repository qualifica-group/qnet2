import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { useWatch } from 'react-hook-form'
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Textarea } from '@/components/ui/textarea'
import {
  buildInstructionsSchema,
  toInstructionsPayload,
  toInstructionsValues,
  type InstructionsFormValues,
} from '@/features/ai-assistant-settings/sections/instructions/instructions-form'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/** Additional instructions, appended to the fixed core of the assistant. */
export const InstructionsSection: SectionComponent<'instructions'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'instructions', InstructionsFormValues>({
    section: 'instructions',
    resolver: zodResolver(buildInstructionsSchema(t, data.instructions_max_chars)),
    defaultValues: toInstructionsValues(data),
    toValues: toInstructionsValues,
    toPayload: toInstructionsPayload,
  })
  const length = useWatch({ control: form.control, name: 'instructions' }).length

  return (
    <SectionForm
      form={form}
      onSubmit={onSubmit}
      isPending={isPending}
      title={t('instructions.title')}
      description={t('instructions.description')}
    >
      <FormField
        control={form.control}
        name="instructions"
        render={({ field }) => (
          <FormItem>
            <FormLabel>{t('instructions.label')}</FormLabel>
            <FormControl>
              <Textarea {...field} rows={16} className="font-mono text-xs" />
            </FormControl>
            <FormDescription>{t('instructions.counter', { count: length, max: data.instructions_max_chars })}</FormDescription>
            <FormMessage />
          </FormItem>
        )}
      />
    </SectionForm>
  )
}

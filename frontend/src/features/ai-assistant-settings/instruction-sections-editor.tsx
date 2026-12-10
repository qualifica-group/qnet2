import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { z } from 'zod'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Form, FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Textarea } from '@/components/ui/textarea'
import type { InstructionSectionKey } from '@/features/ai-assistant-settings/contracts'

const INSTRUCTION_SECTION_KEYS: InstructionSectionKey[] = [
  'role',
  'constraints',
  'context',
  'format',
  'examples',
  'avoid',
  'success_criteria',
]

type SectionTexts = Partial<Record<InstructionSectionKey, string>>
interface InstructionPatch {
  instruction_sections?: SectionTexts
  /** Restores the default text of the listed sections. */
  reset_instruction_sections?: InstructionSectionKey[]
}

interface InstructionSectionsEditorProps {
  /** Saved text of each section, as the API returns it. */
  sections: SectionTexts
  /** Longest text of one section: the operating parameter `settings.instructions_max_chars`. */
  maxChars: number
  /** Sends the patch to the API and resolves when the new sections are in `sections`. */
  onSave: (patch: InstructionPatch) => Promise<void>
}

/** The instructions of the assistant, one text box per section, each with its own "restore default". Remount it (`key`) when the saved sections change: the form starts from them. */
export function InstructionSectionsEditor({ sections, maxChars, onSave }: InstructionSectionsEditorProps) {
  const { t } = useTranslation('aiAssistantInstructions')
  const [busy, setBusy] = useState(false)
  const schema = z.object(
    Object.fromEntries(INSTRUCTION_SECTION_KEYS.map((key) => [key, z.string().max(maxChars, t('tooLong', { max: maxChars }))])),
  )
  const form = useForm<Record<InstructionSectionKey, string>>({
    resolver: zodResolver(schema),
    mode: 'onChange',
    defaultValues: Object.fromEntries(INSTRUCTION_SECTION_KEYS.map((key) => [key, sections[key] ?? ''])) as Record<InstructionSectionKey, string>,
  })

  async function send(patch: InstructionPatch) {
    setBusy(true)
    try {
      await onSave(patch)
      toast.success(t('saved'))
    } catch {
      toast.error(t('saveError'))
    } finally {
      setBusy(false)
    }
  }

  const save = form.handleSubmit((values) => {
    const changed = INSTRUCTION_SECTION_KEYS.filter((key) => values[key] !== (sections[key] ?? ''))
    return send({ instruction_sections: Object.fromEntries(changed.map((key) => [key, values[key]])) })
  })

  return (
    <Form {...form}>
      <section className="contents" aria-labelledby="instruction-sections-title">
        <form noValidate onSubmit={save} className="flex flex-col gap-3">
          <div>
            <h2 id="instruction-sections-title" className="text-base font-medium">{t('title')}</h2>
            <p className="text-sm text-muted-foreground">{t('description')}</p>
          </div>
          {INSTRUCTION_SECTION_KEYS.map((key) => (
            <FormField
              key={key}
              control={form.control}
              name={key}
              render={({ field, fieldState }) => (
                <FormItem className="gap-1">
                  <div className="flex items-center justify-between gap-2">
                    <FormLabel>{t(`sections.${key}`)}</FormLabel>
                    <Button type="button" variant="ghost" size="sm" disabled={busy} onClick={() => send({ reset_instruction_sections: [key] })}>
                      {t('restoreSection')}
                    </Button>
                  </div>
                  <FormControl>
                    <Textarea rows={8} {...field} />
                  </FormControl>
                  {fieldState.error ? null : <FormDescription className="text-xs">{t('counter', { count: field.value.length, max: maxChars })}</FormDescription>}
                  <FormMessage className="text-xs" />
                </FormItem>
              )}
            />
          ))}
          <div className="flex flex-wrap gap-2">
            <Button type="submit" disabled={busy || !form.formState.isDirty || Object.keys(form.formState.errors).length > 0}>
              {t('save')}
            </Button>
            <AlertDialog>
              <AlertDialogTrigger asChild>
                <Button type="button" variant="outline" disabled={busy}>{t('restoreAll')}</Button>
              </AlertDialogTrigger>
              <AlertDialogContent>
                <AlertDialogHeader>
                  <AlertDialogTitle>{t('restoreAllTitle')}</AlertDialogTitle>
                  <AlertDialogDescription>{t('restoreAllDescription')}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                  <AlertDialogCancel>{t('cancel')}</AlertDialogCancel>
                  <AlertDialogAction onClick={() => send({ reset_instruction_sections: INSTRUCTION_SECTION_KEYS })}>{t('confirm')}</AlertDialogAction>
                </AlertDialogFooter>
              </AlertDialogContent>
            </AlertDialog>
          </div>
        </form>
      </section>
    </Form>
  )
}

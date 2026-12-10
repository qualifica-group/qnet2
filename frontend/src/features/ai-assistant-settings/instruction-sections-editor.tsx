import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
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
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import type { InstructionSectionKey, UpdateAiAssistantSettingsV2Payload } from '@/features/ai-assistant-settings/contracts'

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
type InstructionPatch = Pick<UpdateAiAssistantSettingsV2Payload, 'instruction_sections' | 'reset_instruction_sections'>

interface InstructionSectionsEditorProps {
  /** Saved text of each section, as the API returns it. */
  sections: SectionTexts
  /** Longest text of one section: the operating parameter `settings.instructions_max_chars`. */
  maxChars: number
  /** Sends the patch to the API and resolves when the new sections are in `sections`. */
  onSave: (patch: InstructionPatch) => Promise<void>
}

/** The instructions of the assistant, one text box per section, each with its own "restore default". */
export function InstructionSectionsEditor({ sections, maxChars, onSave }: InstructionSectionsEditorProps) {
  const { t } = useTranslation('aiAssistantInstructions')
  const [drafts, setDrafts] = useState<SectionTexts>(sections)
  const [busy, setBusy] = useState(false)

  // New saved text from the API replaces the drafts (state adjusted during render, not in an effect)
  const [seen, setSeen] = useState(sections)
  if (seen !== sections) {
    setSeen(sections)
    setDrafts(sections)
  }

  const text = (key: InstructionSectionKey) => drafts[key] ?? ''
  const changed = INSTRUCTION_SECTION_KEYS.filter((key) => text(key) !== (sections[key] ?? ''))
  const tooLong = INSTRUCTION_SECTION_KEYS.some((key) => text(key).length > maxChars)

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

  return (
    <section className="flex flex-col gap-3" aria-labelledby="instruction-sections-title">
      <div>
        <h2 id="instruction-sections-title" className="text-base font-medium">{t('title')}</h2>
        <p className="text-sm text-muted-foreground">{t('description')}</p>
      </div>
      {INSTRUCTION_SECTION_KEYS.map((key) => (
        <div key={key} className="flex flex-col gap-1">
          <div className="flex items-center justify-between gap-2">
            <Label htmlFor={`instruction-${key}`}>{t(`sections.${key}`)}</Label>
            <Button type="button" variant="ghost" size="sm" disabled={busy} onClick={() => send({ reset_instruction_sections: [key] })}>
              {t('restoreSection')}
            </Button>
          </div>
          <Textarea
            id={`instruction-${key}`}
            rows={8}
            value={text(key)}
            aria-invalid={text(key).length > maxChars}
            onChange={(event) => setDrafts((current) => ({ ...current, [key]: event.target.value }))}
          />
          <p className={text(key).length > maxChars ? 'text-xs text-destructive' : 'text-xs text-muted-foreground'}>
            {text(key).length > maxChars ? t('tooLong', { max: maxChars }) : t('counter', { count: text(key).length, max: maxChars })}
          </p>
        </div>
      ))}
      <div className="flex flex-wrap gap-2">
        <Button
          type="button"
          disabled={busy || tooLong || changed.length === 0}
          onClick={() => send({ instruction_sections: Object.fromEntries(changed.map((key) => [key, text(key)])) })}
        >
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
    </section>
  )
}

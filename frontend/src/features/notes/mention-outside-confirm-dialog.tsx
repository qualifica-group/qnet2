import { useTranslation } from 'react-i18next'
import { TriangleAlert } from 'lucide-react'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import type { MentionableUser, MentionOutsideRole } from '@/features/notes/types'

interface MentionOutsideConfirmDialogProps {
  open: boolean
  outsiders: MentionableUser[]
  role: MentionOutsideRole | null
  /** Codice dell'Offerta di destinazione, per il ruolo che vive su un'Offerta. */
  quoteCode: string | null
  onCancel: () => void
  onConfirm: () => void
}

/**
 * Spec 0441 D-5: prima di inviare una nota che menziona chi non vede il
 * record, spiega cosa succedera' a quelle persone. Annulla torna all'editor.
 */
export function MentionOutsideConfirmDialog({
  open,
  outsiders,
  role,
  quoteCode,
  onCancel,
  onConfirm,
}: MentionOutsideConfirmDialogProps) {
  const { t } = useTranslation()

  if (role === null) {
    return null
  }

  const names = outsiders.map((user) => user.label).join(', ')
  const consequences = [
    t(`notes.mentionOutside.confirm.join.${role}`, { quote: quoteCode ?? '' }),
    t(`notes.mentionOutside.confirm.access.${role}`),
    t('notes.mentionOutside.confirm.notified'),
    t('notes.mentionOutside.confirm.permanent'),
  ]

  return (
    <AlertDialog open={open} onOpenChange={(next) => (next ? undefined : onCancel())}>
      <AlertDialogContent>
        <AlertDialogHeader>
          <AlertDialogTitle className="text-base">
            {t(`notes.mentionOutside.confirm.title.${role}`, { names, count: outsiders.length })}
          </AlertDialogTitle>
          <AlertDialogDescription>{t('notes.mentionOutside.confirm.intro')}</AlertDialogDescription>
        </AlertDialogHeader>
        <ul className="flex list-disc flex-col gap-1 pl-5 text-sm">
          {consequences.map((line) => (
            <li key={line}>{line}</li>
          ))}
        </ul>
        {outsiders.some((user) => !user.has_module_access) ? (
          <ul className="flex flex-col gap-1 rounded-md border border-border bg-muted/40 px-2.5 py-1.5 text-xs">
            {outsiders
              .filter((user) => !user.has_module_access)
              .map((user) => (
                <li key={user.id} className="flex items-start gap-1.5">
                  <TriangleAlert className="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                  <span>
                    <span className="font-medium">{user.label}</span>: {t('notes.mentionOutside.noModuleAccess')}
                  </span>
                </li>
              ))}
          </ul>
        ) : null}
        <AlertDialogFooter>
          <AlertDialogCancel>{t('common.cancel')}</AlertDialogCancel>
          <AlertDialogAction onClick={onConfirm}>{t('notes.mentionOutside.confirm.submit')}</AlertDialogAction>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  )
}

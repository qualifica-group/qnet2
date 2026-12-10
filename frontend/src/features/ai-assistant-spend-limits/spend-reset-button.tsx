import { useState } from 'react'
import { useTranslation } from 'react-i18next'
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
import { Button } from '@/components/ui/button'

interface SpendResetButtonProps {
  /** Who is reset: names the button and the question, so a row of a grid reads on its own. */
  subjectName: string
  onConfirm: () => void
  isPending?: boolean
  disabled?: boolean
}

/** "Reset now" of one row: it asks first, and it only calls `onConfirm`: the amounts being typed are not its business. */
export function SpendResetButton({ subjectName, onConfirm, isPending, disabled }: SpendResetButtonProps) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const [asking, setAsking] = useState(false)

  return (
    <>
      <Button type="button" variant="outline" size="xs" className="bg-card" disabled={disabled || isPending} aria-label={t('reset.buttonFor', { name: subjectName })} onClick={() => setAsking(true)}>
        {t('reset.button')}
      </Button>
      <AlertDialog open={asking} onOpenChange={setAsking}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>{t('reset.title', { name: subjectName })}</AlertDialogTitle>
            <AlertDialogDescription>{t('reset.description', { name: subjectName })}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>{t('reset.cancel')}</AlertDialogCancel>
            <AlertDialogAction onClick={onConfirm}>{t('reset.confirm')}</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </>
  )
}

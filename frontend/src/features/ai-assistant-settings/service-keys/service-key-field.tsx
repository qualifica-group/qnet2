import { Check, X } from 'lucide-react'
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
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import type { AiService, ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'
import { useServiceKeyField } from './use-service-key-field'

interface ServiceKeyFieldProps {
  service: AiService
  status: ServiceCredentialStatus
  /** `rejected`: the service answered 401 or 403; `missing`: no key for the active service. */
  error?: 'rejected' | 'missing' | null
}

/**
 * Key of one service (spec assistente-ai-impostazioni-ui, ticket 02). The key is visible while it is typed and is
 * applied on its own, outside the Save of the section: check mark or Enter applies, cross or Escape goes back to
 * the saved key. The saved key is never read back: only presence, last four characters, date and author.
 */
export function ServiceKeyField({ service, status, error = null }: ServiceKeyFieldProps) {
  const { t } = useTranslation('aiServiceKeys')
  const field = useServiceKeyField(service, status, error)
  const { inputId, errorId, value, message, serviceName, updatedAt } = field

  return (
    <div className="flex min-w-0 flex-1 flex-col gap-1.5">
      <div className="flex flex-wrap items-center gap-x-6 gap-y-1.5">
        <Label htmlFor={inputId} className="sm:w-36 sm:shrink-0">
          {t('key.label', { service: serviceName })}
        </Label>
        <div className="flex min-w-56 flex-1 items-center gap-1.5">
          <Input
            id={inputId}
            type="text"
            autoComplete="off"
            autoCapitalize="off"
            autoCorrect="off"
            spellCheck={false}
            data-1p-ignore
            data-lpignore="true"
            value={value}
            placeholder={t('key.placeholder')}
            aria-invalid={message ? true : undefined}
            aria-describedby={message ? errorId : undefined}
            onChange={(event) => field.setValue(event.target.value)}
            onKeyDown={field.onKeyDown}
          />
          <Button type="button" size="icon" variant="secondary" aria-label={t('key.apply')} disabled={!field.canApply} onClick={field.applyKey}>
            <Check />
          </Button>
          <Button type="button" size="icon" variant="secondary" aria-label={t('key.discard')} disabled={value === '' || field.applyPending} onClick={field.discardKey}>
            <X />
          </Button>
        </div>
      </div>
      <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
        <Badge variant={status.present ? 'default' : 'secondary'}>{t(status.present ? 'key.present' : 'key.notSet')}</Badge>
        {status.present ? (
          <span>
            {[
              t('key.lastFour', { lastFour: status.last_four }),
              updatedAt ? t('key.updated', { date: updatedAt }) : null,
              status.updated_by ? t('key.updatedBy', { name: status.updated_by.name }) : null,
            ]
              .filter(Boolean)
              .join(', ')}
          </span>
        ) : null}
        {status.present ? (
          <Button type="button" variant="secondary" size="sm" onClick={() => field.setConfirmingRemoval(true)}>
            {t('key.remove')}
          </Button>
        ) : null}
      </div>
      {message ? (
        <span id={errorId} role="alert" className="text-xs text-destructive">
          {message}
        </span>
      ) : null}
      <AlertDialog open={field.confirmingRemoval} onOpenChange={(open) => (open || field.removePending ? undefined : field.setConfirmingRemoval(false))}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>{t('key.removeTitle', { service: serviceName })}</AlertDialogTitle>
            <AlertDialogDescription>{t('key.removeDescription')}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel disabled={field.removePending}>{t('key.removeCancel')}</AlertDialogCancel>
            <AlertDialogAction
              disabled={field.removePending}
              onClick={(event) => {
                event.preventDefault()
                field.confirmRemoval()
              }}
            >
              {t('key.removeConfirm')}
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  )
}

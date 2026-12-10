import { useId, useState, type KeyboardEvent } from 'react'
import { Check, X } from 'lucide-react'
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
} from '@/components/ui/alert-dialog'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import type { AiService, ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'
import { useApplyServiceKey, useRemoveServiceKey } from '@/features/ai-assistant-settings/hooks'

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
  const { t, i18n } = useTranslation('aiServiceKeys')
  const inputId = useId()
  const errorId = `${inputId}-error`
  const [value, setValue] = useState('')
  const [confirmingRemoval, setConfirmingRemoval] = useState(false)
  const apply = useApplyServiceKey(service)
  const remove = useRemoveServiceKey(service)
  const serviceName = t(`service.${service}`)
  const canApply = value.trim() !== '' && !apply.isPending
  const message = apply.isError ? t('key.applyError') : remove.isError ? t('key.removeError') : error ? t(`key.${error}`) : null
  const updatedAt = status.updated_at ? new Intl.DateTimeFormat(i18n.language, { dateStyle: 'medium' }).format(new Date(status.updated_at)) : null

  function applyKey() {
    if (!canApply) return
    apply.mutate(value.trim(), {
      onSuccess: () => {
        setValue('')
        toast.success(t('key.applied', { service: serviceName }))
      },
    })
  }

  function discardKey() {
    setValue('')
    apply.reset()
  }

  function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === 'Enter') {
      // The field sits in the form of the section: Enter must not save the section
      event.preventDefault()
      applyKey()
    } else if (event.key === 'Escape') {
      discardKey()
    }
  }

  function confirmRemoval() {
    remove.mutate(undefined, {
      onSuccess: () => {
        setConfirmingRemoval(false)
        toast.success(t('key.removed', { service: serviceName }))
      },
    })
  }

  return (
    <div className="flex min-w-0 flex-1 flex-col gap-1.5">
      <div className="flex flex-wrap items-center gap-x-6 gap-y-1.5">
        <Label htmlFor={inputId} className="sm:w-36 sm:shrink-0">
          {t('key.label', { service: serviceName })}
        </Label>
        <div className="flex min-w-0 flex-1 items-center gap-1.5">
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
            onChange={(event) => setValue(event.target.value)}
            onKeyDown={onKeyDown}
          />
          <Button type="button" size="icon" variant="secondary" aria-label={t('key.apply')} disabled={!canApply} onClick={applyKey}>
            <Check />
          </Button>
          <Button type="button" size="icon" variant="secondary" aria-label={t('key.discard')} disabled={value === '' || apply.isPending} onClick={discardKey}>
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
          <Button type="button" variant="secondary" size="sm" onClick={() => setConfirmingRemoval(true)}>
            {t('key.remove')}
          </Button>
        ) : null}
      </div>
      {message ? (
        <span id={errorId} role="alert" className="text-xs text-destructive">
          {message}
        </span>
      ) : null}
      <AlertDialog open={confirmingRemoval} onOpenChange={(open) => (open || remove.isPending ? undefined : setConfirmingRemoval(false))}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>{t('key.removeTitle', { service: serviceName })}</AlertDialogTitle>
            <AlertDialogDescription>{t('key.removeDescription')}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel disabled={remove.isPending}>{t('key.removeCancel')}</AlertDialogCancel>
            <AlertDialogAction
              disabled={remove.isPending}
              onClick={(event) => {
                event.preventDefault()
                confirmRemoval()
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

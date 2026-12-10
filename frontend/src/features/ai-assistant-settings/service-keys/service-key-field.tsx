import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import type { AiService, ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'

interface ServiceKeyFieldProps {
  service: AiService
  status: ServiceCredentialStatus
  /** What the admin typed; empty keeps the saved key. */
  value: string
  markedForRemoval: boolean
  /** `rejected`: the service answered 401 or 403; `missing`: no key for the active service. */
  error?: 'rejected' | 'missing' | null
  onValueChange: (value: string) => void
  onToggleRemoval: () => void
}

/**
 * Write-only key of one service (spec 0456, pattern of the DocumentiOk connection form): the saved key is
 * never read back, only `present`, the last four characters, the date and the author.
 */
export function ServiceKeyField({ service, status, value, markedForRemoval, error = null, onValueChange, onToggleRemoval }: ServiceKeyFieldProps) {
  const { t, i18n } = useTranslation('aiServiceKeys')
  const inputId = useId()
  const errorId = `${inputId}-error`
  const serviceName = t(`service.${service}`)
  const updatedAt = status.updated_at ? new Intl.DateTimeFormat(i18n.language, { dateStyle: 'medium' }).format(new Date(status.updated_at)) : null

  return (
    <div className="flex flex-col gap-1.5">
      <div className="flex items-center justify-between gap-2">
        <Label htmlFor={inputId}>{t('key.label', { service: serviceName })}</Label>
        <Badge variant={status.present ? 'default' : 'secondary'}>{t(status.present ? 'key.present' : 'key.notSet')}</Badge>
      </div>
      <Input
        id={inputId}
        type="password"
        autoComplete="new-password"
        value={value}
        disabled={markedForRemoval}
        placeholder={t('key.placeholder')}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? errorId : undefined}
        onChange={(event) => onValueChange(event.target.value)}
      />
      {status.present ? (
        <p className="text-xs text-muted-foreground">
          {[
            t('key.lastFour', { lastFour: status.last_four }),
            updatedAt ? t('key.updated', { date: updatedAt }) : null,
            status.updated_by ? t('key.updatedBy', { name: status.updated_by.name }) : null,
          ]
            .filter(Boolean)
            .join(', ')}
        </p>
      ) : null}
      {markedForRemoval ? <p className="text-xs text-muted-foreground">{t('key.removePending')}</p> : <p className="text-xs text-muted-foreground">{t('key.hint')}</p>}
      {error ? (
        <span id={errorId} role="alert" className="text-xs text-destructive">
          {t(`key.${error}`)}
        </span>
      ) : null}
      {status.present ? (
        <Button type="button" variant="secondary" size="sm" className="self-start" onClick={onToggleRemoval}>
          {t(markedForRemoval ? 'key.keepKey' : 'key.remove')}
        </Button>
      ) : null}
    </div>
  )
}

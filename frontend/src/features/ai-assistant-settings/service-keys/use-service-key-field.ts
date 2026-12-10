import { useId, useState, type KeyboardEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import type { AiService, ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'
import { useApplyServiceKey, useRemoveServiceKey } from '@/features/ai-assistant-settings/hooks'

/** State and keys of the key field of one service: typing, applying outside the section Save, confirmed removal. */
export function useServiceKeyField(service: AiService, status: ServiceCredentialStatus, error: 'rejected' | 'missing' | null) {
  const { t, i18n } = useTranslation('aiServiceKeys')
  const inputId = useId()
  const [value, setValue] = useState('')
  const [confirmingRemoval, setConfirmingRemoval] = useState(false)
  const apply = useApplyServiceKey(service)
  const remove = useRemoveServiceKey(service)
  const serviceName = t(`service.${service}`)
  const canApply = value.trim() !== '' && !apply.isPending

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

  return {
    inputId,
    errorId: `${inputId}-error`,
    value,
    setValue,
    canApply,
    applyPending: apply.isPending,
    removePending: remove.isPending,
    confirmingRemoval,
    setConfirmingRemoval,
    serviceName,
    message: apply.isError ? t('key.applyError') : remove.isError ? t('key.removeError') : error ? t(`key.${error}`) : null,
    updatedAt: status.updated_at ? new Intl.DateTimeFormat(i18n.language, { dateStyle: 'medium' }).format(new Date(status.updated_at)) : null,
    applyKey,
    discardKey,
    onKeyDown,
    confirmRemoval,
  }
}

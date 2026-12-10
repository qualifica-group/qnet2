import { useTranslation } from 'react-i18next'
import { useFormLeaveGuard } from '@/features/modules/use-form-leave-guard'

/** Mounted only while a tab has unsaved edits: it asks before a link, Back or a reload takes the person away. */
export function UnsavedChangesGuard() {
  const { t } = useTranslation('aiAssistantRestrictions')
  const { navigationGuard } = useFormLeaveGuard({
    title: t('leaveConfirm.title'),
    description: t('leaveConfirm.description'),
    confirmLabel: t('leaveConfirm.confirm'),
    cancelLabel: t('leaveConfirm.cancel'),
    tone: 'warning',
  })

  return navigationGuard
}

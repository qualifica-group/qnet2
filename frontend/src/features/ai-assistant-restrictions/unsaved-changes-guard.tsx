import { useTranslation } from 'react-i18next'
import { useFormLeaveGuard } from '@/features/modules/use-form-leave-guard'

/** Mounted only while a tab has unsaved edits: it asks before a link, Back or a reload takes the person away. `namespace` holds its `leaveConfirm` texts. */
export function UnsavedChangesGuard({ namespace }: { namespace: string }) {
  const { t } = useTranslation(namespace)
  const { navigationGuard } = useFormLeaveGuard({
    title: t('leaveConfirm.title'),
    description: t('leaveConfirm.description'),
    confirmLabel: t('leaveConfirm.confirm'),
    cancelLabel: t('leaveConfirm.cancel'),
    tone: 'warning',
  })

  return navigationGuard
}

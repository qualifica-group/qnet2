import type { TFunction } from 'i18next'

import type { RequestWorkPanel } from './types'

/**
 * The toast after a successful "Nuova richiesta": how many offers were
 * created (spec 0411) and, when the anagrafica already had an open
 * opportunity, which one took them (user request 2026-12-01).
 */
export function requestCreateSuccessMessage(
  t: TFunction,
  created: Pick<RequestWorkPanel, 'id' | 'created_quote_ids' | 'attached_opportunity'>,
): string {
  const count = (created.created_quote_ids ?? [created.id]).length
  const attached = created.attached_opportunity

  if (attached) {
    return count > 1
      ? t('requestManagement.form.create.successAttachedPerRoot', { count, name: attached.name })
      : t('requestManagement.form.create.successAttached', { name: attached.name })
  }

  return count > 1
    ? t('requestManagement.form.create.successPerRoot', { count })
    : t('requestManagement.form.create.success')
}

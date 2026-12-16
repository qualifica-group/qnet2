import { useMemo } from 'react'
import { useWatch, type UseFormReturn } from 'react-hook-form'
import { useForSelectLabels } from '@/features/for-select/use-for-select'
import { USERS_FOR_SELECT_RESOURCE } from '@/features/users/for-select-api'
import type { CompanySiteFormValues } from '@/features/company-sites/use-company-site-form'
import { RESPONSIBLE_FIELDS, type CompanySiteResponsibles } from '@/features/company-sites/types'

/** Placeholder while the label of a picked user is still being fetched. */
const LABEL_LOADING = '…'

/**
 * On the create draft the form holds only user ids: resolves each picked one to
 * the `{id,label}` the closed row shows (same approach as the company row).
 */
export function useDraftResponsibles(form: UseFormReturn<CompanySiteFormValues>): CompanySiteResponsibles {
  const ids = useWatch({
    control: form.control,
    name: RESPONSIBLE_FIELDS.map((field) => `${field}_id` as const),
  })
  const pickedIds = useMemo(() => ids.filter((id): id is number => id !== null), [ids])
  const labels = useForSelectLabels({ resource: USERS_FOR_SELECT_RESOURCE, ids: pickedIds })

  return useMemo(
    () =>
      Object.fromEntries(
        RESPONSIBLE_FIELDS.map((field, index) => {
          const id = ids[index]
          return [field, id === null ? null : { id, label: labels.get(id)?.label ?? LABEL_LOADING }]
        }),
      ) as CompanySiteResponsibles,
    [ids, labels],
  )
}

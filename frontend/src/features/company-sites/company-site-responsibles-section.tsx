import { useTranslation } from 'react-i18next'
import { UserCog } from 'lucide-react'
import type { UseFormReturn } from 'react-hook-form'
import { DetailEmpty } from '@/components/detail/detail-panel'
import { RecordFieldList, RecordSection } from '@/components/detail/record-panel'
import { RelationSelectField } from '@/components/form/relation-select-field'
import { RecordInlineField, type InlineEdit } from '@/components/record-form/record-inline-field'
import { USERS_FOR_SELECT_RESOURCE } from '@/features/users/for-select-api'
import type { CompanySiteFormValues } from '@/features/company-sites/use-company-site-form'
import { RESPONSIBLE_FIELDS, type CompanySiteResponsibles } from '@/features/company-sites/types'

interface CompanySiteResponsiblesSectionProps {
  form: UseFormReturn<CompanySiteFormValues>
  inline: InlineEdit
  /** What each closed row shows: the persisted users on a detail, the ones resolved from the draft's ids on create. */
  responsibles: CompanySiteResponsibles
}

/** "Responsabili": the six people of the site, each picked from the users for-select list. */
export function CompanySiteResponsiblesSection({ form, inline, responsibles }: CompanySiteResponsiblesSectionProps) {
  const { t } = useTranslation()

  return (
    <RecordSection title={t('companySites.form.sections.responsibles.title')} icon={<UserCog />}>
      <RecordFieldList>
        {RESPONSIBLE_FIELDS.map((field) => {
          const label = t(`companySites.form.responsibles.${field}`)
          const user = responsibles[field]
          return (
            <RecordInlineField
              key={field}
              field={`${field}_id`}
              label={label}
              inline={inline}
              editor={
                <RelationSelectField
                  control={form.control}
                  name={`${field}_id`}
                  metaKey={`${field}_id`}
                  label={label}
                  resource={USERS_FOR_SELECT_RESOURCE}
                  searchPlaceholder={t('companySites.form.responsibles.search')}
                  selected={user ? { id: user.id, name: user.label } : null}
                  placeholder={t('companySites.form.responsibles.placeholder')}
                  emptyLabel={t('companySites.form.responsibles.empty')}
                  errorLabel={t('companySites.form.responsibles.error')}
                  clearLabel={t('common.clear')}
                  retryLabel={t('common.retry')}
                />
              }
            >
              {user ? user.label : <DetailEmpty />}
            </RecordInlineField>
          )
        })}
      </RecordFieldList>
    </RecordSection>
  )
}

import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'

export interface InvalidAmount {
  id: string
  name: string
}

interface LimitTabFrameProps {
  isLoading: boolean
  isError: boolean
  /** Above the search: what is not a row (period, general limit, rules). */
  top?: ReactNode
  searchLabel: string
  searchPlaceholder: string
  search: string
  onSearchChange: (search: string) => void
  /** Filters beside the search box. */
  filters?: ReactNode
  isEmpty: boolean
  emptyText: string
  hint?: string
  isDirty: boolean
  isValid: boolean
  isSaving: boolean
  /** The amounts refused, written beside Save (a grid row is too low for a message), also for rows the search hides. */
  invalidAmounts: InvalidAmount[]
  onSave: () => void
  /** The grid. */
  children: ReactNode
}

/** What the "Functions" and "People" tabs share: loading and error states, search, the grid slot and the tab's own Save. */
export function LimitTabFrame({
  isLoading,
  isError,
  top,
  searchLabel,
  searchPlaceholder,
  search,
  onSearchChange,
  filters,
  isEmpty,
  emptyText,
  hint,
  isDirty,
  isValid,
  isSaving,
  invalidAmounts,
  onSave,
  children,
}: LimitTabFrameProps) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  if (isLoading) return <Skeleton className="h-64 w-full" aria-busy="true" />
  if (isError) return <p role="alert" className="text-sm text-destructive">{t('loadError')}</p>

  return (
    <div className="flex flex-col gap-3">
      {top}
      <div className="flex flex-wrap items-center gap-3">
        <Input type="search" aria-label={searchLabel} placeholder={searchPlaceholder} value={search} onChange={(event) => onSearchChange(event.target.value)} className="max-w-xs" />
        {filters}
      </div>
      {isEmpty ? <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{emptyText}</p> : children}
      {hint ? <p className="text-xs text-muted-foreground">{hint}</p> : null}
      <div className="flex flex-wrap items-center justify-end gap-3">
        {invalidAmounts.map(({ id, name }) => (
          <p key={id} id={id} role="alert" className="text-xs text-destructive">{t('amountField.invalidFor', { name })} {t('amountField.invalid')}</p>
        ))}
        <Button type="button" onClick={onSave} disabled={!isDirty || !isValid || isSaving}>
          {t(isSaving ? 'actions.saving' : 'actions.save')}
        </Button>
      </div>
    </div>
  )
}

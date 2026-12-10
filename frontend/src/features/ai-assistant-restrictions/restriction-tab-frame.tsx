import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'

interface RestrictionTabFrameProps {
  search: string
  onSearchChange: (search: string) => void
  isLoading: boolean
  isError: boolean
  isEmpty: boolean
  isPending: boolean
  isDirty: boolean
  onSave: () => void
  /** Filters beside the search box. */
  filters?: ReactNode
  hint: string
  children: ReactNode
}

/** What both tabs share: search, loading and error states, the grid slot and the tab's own Save. */
export function RestrictionTabFrame({
  search,
  onSearchChange,
  isLoading,
  isError,
  isEmpty,
  isPending,
  isDirty,
  onSave,
  filters,
  hint,
  children,
}: RestrictionTabFrameProps) {
  const { t } = useTranslation('aiAssistantRestrictions')

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center gap-3">
        <Input
          type="search"
          aria-label={t('search.label')}
          placeholder={t('search.placeholder')}
          value={search}
          onChange={(event) => onSearchChange(event.target.value)}
          className="max-w-xs"
        />
        {filters}
      </div>
      {isLoading ? (
        <Skeleton className="h-64 w-full" aria-busy="true" />
      ) : isError ? (
        <p role="alert" className="text-sm text-destructive">{t('loadError')}</p>
      ) : isEmpty ? (
        <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{t('empty')}</p>
      ) : (
        children
      )}
      <p className="text-xs text-muted-foreground">{hint}</p>
      <div className="flex justify-end">
        <Button type="button" onClick={onSave} disabled={!isDirty || isPending}>
          {t(isPending ? 'actions.saving' : 'actions.save')}
        </Button>
      </div>
    </div>
  )
}

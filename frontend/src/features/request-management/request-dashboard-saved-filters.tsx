import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import axios from 'axios'
import { toast } from 'sonner'
import { Bookmark, BookmarkPlus, Check, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { useConfirm } from '@/components/confirm-dialog-context'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { useAbilities } from '@/features/auth/use-abilities'
import { FILTER_VIEW_VISIBILITY_ICONS } from '@/features/table/filter-view-visibility'
import { FilterViewVisibilityPicker } from '@/features/table/filter-view-visibility-picker'
import { SharedWithHint } from '@/features/table/shared-with-hint'
import { useFilterViewSharing } from '@/features/table/use-filter-view-sharing'
import type { ReportFilterView, ReportFilterViewFilters } from '@/features/request-management/report-filter-views-api'
import { isSameReportFilterView } from '@/features/request-management/report-filter-views'
import { useReportFilterViewMutations, useReportFilterViews } from '@/features/request-management/use-report-filter-views'
import { apiErrorMessage } from '@/lib/forbidden-message'
import { cn } from '@/lib/utils'

/** Server-side max length of a saved filter's name (`RequestStatisticsFilterViewRequest`). */
const VIEW_NAME_MAX_LENGTH = 80
/** Same permission as the tables' saved filters (spec 0454 D-4). */
const PUBLISH_PERMISSION = 'table-filter-views.publish'
const HTTP_UNPROCESSABLE = 422
const GROUP_LABEL_CLASS = 'text-[11px] font-medium uppercase tracking-wide text-muted-foreground'

const EMPTY_VIEWS: ReportFilterView[] = []

interface SavedFilterRowProps {
  view: ReportFilterView
  active: boolean
  onApply: (view: ReportFilterView) => void
  onDelete: (view: ReportFilterView) => void
}

/** One saved filter: visibility glyph, name applies it, owner-only trash. */
function SavedFilterRow({ view, active, onApply, onDelete }: SavedFilterRowProps) {
  const { t } = useTranslation()
  const VisibilityIcon = FILTER_VIEW_VISIBILITY_ICONS[view.visibility]

  return (
    <div className="group/row flex items-center gap-1">
      <DropdownMenuItem
        className={cn('min-w-0 flex-1 gap-2', active && 'bg-accent/60')}
        title={t('table.applyView')}
        onSelect={() => onApply(view)}
      >
        <VisibilityIcon aria-hidden="true" className="text-muted-foreground" />
        <span className="truncate">{view.name}</span>
        <span className="ml-auto flex shrink-0 items-center gap-1.5">
          {active ? <Check aria-label={t('table.viewActive')} className="size-3.5 text-primary" /> : null}
          <SharedWithHint view={view} />
        </span>
      </DropdownMenuItem>

      {view.owned ? (
        <DropdownMenuItem
          variant="destructive"
          className="shrink-0 px-2 opacity-0 transition-opacity group-hover/row:opacity-100 focus:opacity-100"
          aria-label={t('table.deleteView')}
          onSelect={() => onDelete(view)}
        >
          <Trash2 aria-hidden="true" />
        </DropdownMenuItem>
      ) : null}
    </div>
  )
}

export interface DashboardSavedFiltersProps {
  /** The applied selection, normalized: what a new saved filter keeps. */
  current: ReportFilterViewFilters
  /** False until the applied filters can drive a request: nothing to save yet. */
  canSave: boolean
  onApply: (filters: ReportFilterViewFilters) => void
}

/**
 * "Filtri salvati" of the statistics (spec 0454), the twin of the tables'
 * `FilterViewsControl`: lists my filters and the ones shared with me, applies
 * one with a click, deletes my own, and saves the applied selection under a
 * name, private, shared with everyone or with chosen people (spec 0455;
 * sharing only with `table-filter-views.publish`).
 */
export function DashboardSavedFilters({ current, canSave, onApply }: DashboardSavedFiltersProps) {
  const { t, i18n } = useTranslation()
  const confirm = useConfirm()
  const { can } = useAbilities()
  const views = useReportFilterViews().data ?? EMPTY_VIEWS
  const { create, remove } = useReportFilterViewMutations()

  const [open, setOpen] = useState(false)
  const [name, setName] = useState('')
  const sharing = useFilterViewSharing()

  const owned = views.filter((view) => view.owned)
  const shared = views.filter((view) => !view.owned)
  const saveEnabled = canSave && name.trim().length > 0 && sharing.isComplete && !create.isPending

  const handleOpenChange = (next: boolean) => {
    setOpen(next)
    if (!next) {
      setName('')
      sharing.reset()
    }
  }

  const handleDelete = async (view: ReportFilterView) => {
    const confirmed = await confirm({ tone: 'destructive', title: t('table.deleteView'), description: t('table.confirmAction') })
    if (!confirmed) {
      return
    }
    try {
      await remove.mutateAsync(view.id)
      toast.success(t('table.viewDeleted'))
    } catch (error) {
      toast.error(apiErrorMessage(error, t('table.viewDeleteError'), i18n))
    }
  }

  const handleSave = async () => {
    if (!saveEnabled) {
      return
    }
    try {
      await create.mutateAsync({ name: name.trim(), ...sharing.payload, filters: current })
      toast.success(t('table.viewSaved'))
      handleOpenChange(false)
    } catch (error) {
      const duplicateName =
        axios.isAxiosError(error) &&
        error.response?.status === HTTP_UNPROCESSABLE &&
        Boolean(error.response.data?.errors?.name)
      toast.error(duplicateName ? t('table.duplicateViewName') : apiErrorMessage(error, t('table.viewSaveError'), i18n))
    }
  }

  const row = (view: ReportFilterView) => (
    <SavedFilterRow
      key={view.id}
      view={view}
      active={isSameReportFilterView(view.filters, current)}
      onApply={(target) => onApply(target.filters)}
      onDelete={(target) => void handleDelete(target)}
    />
  )

  return (
    <DropdownMenu open={open} onOpenChange={handleOpenChange}>
      <DropdownMenuTrigger asChild>
        <Button type="button" size="sm" variant="outline" className="gap-1.5 bg-card">
          <Bookmark aria-hidden="true" className="size-3.5" />
          {t('table.savedFilters')}
          {views.length > 0 ? (
            <span className="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-primary-foreground">
              {views.length}
            </span>
          ) : null}
        </Button>
      </DropdownMenuTrigger>

      <DropdownMenuContent align="end" className="w-80 max-w-[calc(100vw-1rem)] p-0">
        <div className="max-h-64 overflow-y-auto p-1">
          {views.length === 0 ? (
            <div className="flex flex-col items-center gap-1 px-3 py-6 text-center">
              <Bookmark aria-hidden="true" className="size-5 text-muted-foreground/60" />
              <p className="text-xs text-muted-foreground">{t('table.noSavedViews')}</p>
            </div>
          ) : null}

          {owned.length > 0 ? (
            <>
              <DropdownMenuLabel className={GROUP_LABEL_CLASS}>{t('table.myViews')}</DropdownMenuLabel>
              {owned.map(row)}
            </>
          ) : null}

          {shared.length > 0 ? (
            <>
              {owned.length > 0 ? <DropdownMenuSeparator /> : null}
              <DropdownMenuLabel className={GROUP_LABEL_CLASS}>{t('table.sharedViews')}</DropdownMenuLabel>
              {shared.map(row)}
            </>
          ) : null}
        </div>

        {/* Radix Menu grabs keystrokes for typeahead and closes on Tab: stopping
            propagation (except Escape) keeps the form typable. */}
        <div
          className="flex flex-col gap-2 border-t bg-muted/40 px-3 py-3"
          onKeyDown={(event) => {
            if (event.key !== 'Escape') {
              event.stopPropagation()
            }
          }}
        >
          <div className="flex items-center gap-1.5">
            <BookmarkPlus aria-hidden="true" className="size-3.5 text-muted-foreground" />
            <span className="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
              {t('table.saveViewHeading')}
            </span>
          </div>
          <p className="text-xs text-muted-foreground">{t('requestManagement.dashboard.savedFilters.periodHint')}</p>
          <Input
            value={name}
            onChange={(event) => setName(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === 'Enter') {
                event.preventDefault()
                void handleSave()
              }
            }}
            placeholder={t('table.viewNamePlaceholder')}
            aria-label={t('table.viewNamePlaceholder')}
            autoComplete="off"
            maxLength={VIEW_NAME_MAX_LENGTH}
            className="h-8"
          />
          <FilterViewVisibilityPicker sharing={sharing} canPublish={can(PUBLISH_PERMISSION)} />
          <Button type="button" size="sm" className="w-full" disabled={!saveEnabled} onClick={() => void handleSave()}>
            <BookmarkPlus aria-hidden="true" />
            {t('table.saveView')}
          </Button>
        </div>
      </DropdownMenuContent>
    </DropdownMenu>
  )
}

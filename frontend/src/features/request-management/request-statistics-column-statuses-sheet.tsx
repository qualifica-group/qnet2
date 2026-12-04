import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Columns3 } from 'lucide-react'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import { FILTERS_SHEET_BODY_CLASS, FiltersSheet, FiltersSheetFooter } from '@/components/ui/filters-sheet'
import { SegmentedControl } from '@/components/ui/segmented-control'
import { Can } from '@/features/auth/can'
import { REQUEST_STATISTICS_CONFIGURE_PERMISSION } from '@/features/request-management/types'
import { ColumnStatusesSection } from '@/features/request-management/request-statistics-column-statuses-section'
import { FormatRulesSection } from '@/features/request-management/request-statistics-format-rules-section'
import { useRequestStatisticsColumnStatuses } from '@/features/request-management/use-request-statistics-column-statuses'
import { useFormatRulesEditor } from '@/features/request-management/use-request-statistics-format-rules'

const SHEET_DEFAULT_WIDTH = 640
const FORM_ID = 'request-statistics-column-statuses-form'

const SECTIONS = ['statuses', 'formatting'] as const
type Section = (typeof SECTIONS)[number]

/** The button and its sheet; mounted only for who may configure, so nothing is fetched for the others. */
function ColumnStatusesConfigurator() {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const [section, setSection] = useState<Section>('statuses')
  const statuses = useRequestStatisticsColumnStatuses(open)
  const formatting = useFormatRulesEditor(open)

  const handleOpenChange = (next: boolean) => {
    if (!next) {
      statuses.discard()
      formatting.discard()
    }
    setOpen(next)
  }

  // One "Salva" for both sections (spec 0453 D-1): each saves only if edited;
  // rules with errors stop everything and bring their section into view.
  const save = async () => {
    if (formatting.isDirty && formatting.hasErrors) {
      await formatting.save()
      setSection('formatting')
      toast.error(t('requestStatisticsFormatRules.errors.fixBeforeSave'))
      return
    }
    try {
      await Promise.all([
        statuses.isDirty ? statuses.save() : null,
        formatting.isDirty ? formatting.save() : null,
      ])
    } catch {
      return // each section has already told what failed
    }
    toast.success(t('requestStatisticsColumns.saved'))
    setOpen(false)
  }

  const discardAll = () => {
    statuses.discard()
    formatting.discard()
  }

  const isDirty = statuses.isDirty || formatting.isDirty
  // An edit needs its section loaded, so only saving blocks the footer: a
  // section that failed to load must not block saving the other one.
  const isBusy = statuses.isSaving || formatting.isSaving

  return (
    <>
      <Button
        type="button"
        size="icon-sm"
        variant="outline"
        onClick={() => setOpen(true)}
        aria-label={t('requestStatisticsColumns.open')}
        title={t('requestStatisticsColumns.open')}
      >
        <Columns3 aria-hidden="true" className="size-3.5" />
      </Button>

      <FiltersSheet
        open={open}
        onOpenChange={handleOpenChange}
        title={t('requestStatisticsColumns.title')}
        description={t('requestStatisticsColumns.description')}
        defaultWidth={SHEET_DEFAULT_WIDTH}
        storageKey="sheet-width:request-statistics-column-statuses"
      >
        <form
          id={FORM_ID}
          className={FILTERS_SHEET_BODY_CLASS}
          onSubmit={(event) => {
            event.preventDefault()
            void save()
          }}
        >
          <SegmentedControl
            aria-label={t('requestStatisticsColumns.sectionsLabel')}
            value={section}
            onValueChange={setSection}
            options={SECTIONS.map((key) => ({ value: key, label: t(`requestStatisticsColumns.sections.${key}`) }))}
          />
          {section === 'statuses' ? (
            <ColumnStatusesSection config={statuses} />
          ) : (
            <FormatRulesSection editor={formatting} />
          )}
        </form>
        <FiltersSheetFooter
          formId={FORM_ID}
          labels={{
            reset: t('requestStatisticsColumns.actions.reset'),
            cancel: t('requestStatisticsColumns.actions.cancel'),
            apply: t('requestStatisticsColumns.actions.save'),
          }}
          onReset={discardAll}
          onCancel={() => handleOpenChange(false)}
          disabled={isBusy || !isDirty}
        />
      </FiltersSheet>
    </>
  )
}

/**
 * "Colonne e stati" (spec 0391 D-7, spec 0453 D-1): the page action, shown to
 * who may configure, and the sheet with its two sections: which working
 * statuses each status-based column counts, and the conditional formatting
 * of the operator cells.
 */
export function RequestStatisticsColumnStatusesButton() {
  return (
    <Can permission={REQUEST_STATISTICS_CONFIGURE_PERMISSION}>
      <ColumnStatusesConfigurator />
    </Can>
  )
}

import { type ReactNode, useCallback, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Plus } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { PageHeader } from '@/components/page-header'
import { ListTreeTabs } from '@/features/tree/list-tree-tabs'
import { TreeView } from '@/features/tree/tree-view'
import { useListTreeView } from '@/features/tree/use-list-tree-view'
import { QUOTE_TREE_MODULE } from '@/features/quotes/quote-tree-config'
import { Can } from '@/features/auth/can'
import { useAbilities } from '@/features/auth/use-abilities'
import { ResourceActivityDialog } from '@/features/activity-log/resource-activity-dialog'
import { NotesDialog } from '@/features/notes/notes-dialog'
import { REQUEST_MANAGEMENT_DOMAIN } from '@/features/request-management/types'
import { StatusFilterTabs } from '@/features/table/status-filter-tabs'
import { TableView, type TableViewHandle } from '@/features/table/table-view'
import { useQuoteSystemStatusTabs } from '@/features/quote-system-statuses/use-quote-system-status-tabs'
import { ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE } from '@/features/table/use-table-config'
import { type ParentCategoryPage, useParentCategoryPage } from '@/features/table/parent-category-page/use-parent-category-page'
import { quoteColumnRenderers } from '@/features/quotes/column-renderers'
import { QUOTES_ACTION_ICONS } from '@/features/quotes/action-icons'
import { QUOTE_CREATE_WITH_OPPORTUNITY_PARAM } from '@/features/quotes/quote-create-params'
import { QuoteNewModeDialog } from '@/features/quotes/quote-new-mode-dialog'
import { QUOTES_DOMAIN } from '@/features/quotes/api'
import { quoteActionHref, useQuoteRowActions } from '@/features/quotes/use-quote-row-actions'

/**
 * Thin Quotes adapter over the generic table (spec 0065, mirrors
 * `OpportunitiesTable`/`ProductsTable`). It mounts `<TableView>` with the
 * `quotes` domain (AC-078: no columns declared client-side), its custom cell
 * renderers and the shared Quotes action wiring (`useQuoteRowActions` — the
 * same hook the Opportunity master/detail panel uses, so the two action sets
 * cannot drift), and delegates the open mode (modal Sheet vs dedicated page)
 * of view/edit/create to `useModuleOpener`, resolved from the user's
 * preference (spec 0042). No stats panel, no documents dialog (both
 * explicitly out of scope, spec 0065 `<out>`). Permission gating is an
 * affordance only; the backend re-authorizes each call.
 */
function QuotesList({ page, viewTabs }: { page: ParentCategoryPage; viewTabs: ReactNode }) {
  const { t } = useTranslation()

  const tableRef = useRef<TableViewHandle>(null)
  const statusTabs = useQuoteSystemStatusTabs(tableRef)
  const refreshGrid = useCallback(() => {
    tableRef.current?.refresh()
  }, [])

  const {
    handleAction,
    isBusy,
    activityRow,
    closeActivity,
    notesTarget,
    closeNotes,
    documentsDialog,
    sheet,
    openCreate,
    openCreateWith,
  } = useQuoteRowActions({ onMutated: refreshGrid })

  // Spec 0396 D-1: who may also create opportunities chooses how to start; everyone else goes straight to the form.
  const { can } = useAbilities()
  const [isChooserOpen, setIsChooserOpen] = useState(false)
  const handleNewQuote = () => (can('opportunities.create') ? setIsChooserOpen(true) : openCreate())
  const startWith = (open: () => void) => () => {
    setIsChooserOpen(false)
    open()
  }

  return (
    <div className="flex flex-1 flex-col gap-4">
      <PageHeader
        leading={viewTabs}
        actions={
          <>
            <StatusFilterTabs
              statuses={statusTabs.statuses}
              active={statusTabs.active}
              counts={statusTabs.counts}
              onSelect={statusTabs.select}
              label={t('quoteSystemStatuses.tabsLabel')}
            />
            <Can permission="quotes.create">
              <Button onClick={handleNewQuote}>
                <Plus aria-hidden="true" />
                {t('quotes.form.newQuote')}
              </Button>
            </Can>
          </>
        }
      />

      <TableView
        key={page.tableKey}
        ref={tableRef}
        domain={QUOTES_DOMAIN}
        scope={page.scope}
        pageAdvancedFilter={page.pageAdvancedFilter}
        advancedFiltersRedirect={page.advancedFiltersRedirect}
        renderers={quoteColumnRenderers}
        onAction={handleAction}
        resolveActionHref={quoteActionHref}
        isBusy={isBusy}
        iconMap={QUOTES_ACTION_ICONS}
        onFilterModelChange={statusTabs.onFilterModelChange}
        onAggregatesChange={statusTabs.onAggregatesChange}
      />

      <QuoteNewModeDialog
        open={isChooserOpen}
        onOpenChange={setIsChooserOpen}
        onExisting={startWith(openCreate)}
        onWithOpportunity={startWith(() => openCreateWith({ [QUOTE_CREATE_WITH_OPPORTUNITY_PARAM]: 1 }))}
      />

      {sheet}

      {documentsDialog}

      <ResourceActivityDialog
        resource={QUOTES_DOMAIN}
        row={activityRow}
        onOpenChange={closeActivity}
      />

      <NotesDialog
        entityType={REQUEST_MANAGEMENT_DOMAIN}
        entityId={notesTarget?.opportunityId ?? null}
        lockedQuoteId={notesTarget?.quoteId ?? null}
        title={notesTarget?.code}
        onOpenChange={closeNotes}
        onThreadChanged={refreshGrid}
      />
    </div>
  )
}

/**
 * The page: "Lista" (the grid above) or "Albero" (spec 0447), the same records grouped on levels;
 * a parent category menu entry narrows both (spec 0439).
 */
export function QuotesTable() {
  const page = useParentCategoryPage('/quotes', 'navigation.quotes', QUOTES_DOMAIN, ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE)
  const { view, setView } = useListTreeView()
  const viewTabs = <ListTreeTabs view={view} onViewChange={setView} />

  if (view === 'tree') {
    return (
      <div className="flex flex-1 flex-col gap-4">
        <PageHeader leading={viewTabs} />
        <TreeView key={page.tableKey} module={QUOTE_TREE_MODULE} parentCategoryId={page.scope?.productCategoryBranchId ?? null} />
      </div>
    )
  }

  return <QuotesList page={page} viewTabs={viewTabs} />
}

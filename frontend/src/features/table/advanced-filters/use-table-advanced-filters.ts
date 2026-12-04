import { useMemo } from 'react'
import {
  useAdvancedFilters,
  type UseAdvancedFiltersResult,
} from '@/features/table/advanced-filters/use-advanced-filters'
import type { TableConfigScope } from '@/features/table/use-table-config'
import type {
  AdvancedFilterDescriptor,
  AdvancedFiltersRedirect,
  AdvancedFilterValues,
  PageAdvancedFilter,
} from '@/features/table/advanced-filters/types'

interface UseTableAdvancedFiltersArgs {
  domain: string
  /** Forwarded verbatim to `useAdvancedFilters` (spec 0064 category tab, 0374 attribute columns). */
  scope?: TableConfigScope
  /** `TableConfig.advancedFilters`, undefined until the config loads. */
  descriptors: AdvancedFilterDescriptor[] | undefined
  /** `TableConfig.appliedAdvancedFilters`. */
  applied: AdvancedFilterValues | null | undefined
  /** Invoked once after Apply/Reset persists, to purge-reload the grid exactly once. */
  onApplied: () => void
  /** Forwarded verbatim to `useAdvancedFilters` (spec 0151 D-2). */
  override?: AdvancedFilterValues | null
  /** Forwarded verbatim to `useAdvancedFilters` (spec 0151 D-2). */
  onOverrideCleared?: () => void
  /** Names of the filters this grid does not offer: never shown, never sent. */
  hidden?: readonly string[]
  /** A filter the page fixes: shown with the page's value, kept out of the draft, the requests and the saves. */
  pageFilter?: PageAdvancedFilter
  /** Forwarded verbatim to `useAdvancedFilters`: no Apply button, the draft applies by itself. */
  liveApply?: boolean
  /** Forwarded verbatim to `useAdvancedFilters`. */
  redirect?: AdvancedFiltersRedirect
}

export interface TableAdvancedFiltersState {
  /** Stable-identity descriptor list (`[]` while the config is still loading). */
  descriptors: AdvancedFilterDescriptor[]
  filters: UseAdvancedFiltersResult
}

/**
 * The panel's view of the filters with the page's own filter in it: its value is the page's, a change to it goes to
 * the page, and it is never disabled or invalid, while every other field keeps the hook's state.
 */
function withPageFilter(filters: UseAdvancedFiltersResult, pageFilter: PageAdvancedFilter): UseAdvancedFiltersResult {
  const isPageFilter = (descriptor: AdvancedFilterDescriptor) => descriptor.name === pageFilter.name

  return {
    ...filters,
    draft: { ...filters.draft, [pageFilter.name]: pageFilter.value },
    setFieldValue: (name, value) => (name === pageFilter.name ? pageFilter.onChange(value) : filters.setFieldValue(name, value)),
    isFieldDisabled: (descriptor) => !isPageFilter(descriptor) && filters.isFieldDisabled(descriptor),
    isFieldInvalid: (descriptor) => !isPageFilter(descriptor) && filters.isFieldInvalid(descriptor),
    dependencyParamsFor: (descriptor) => (isPageFilter(descriptor) ? undefined : filters.dependencyParamsFor(descriptor)),
  }
}

/**
 * Thin composition wrapper around `useAdvancedFilters` for `TableView`
 * (engineering.md §6): resolves the descriptor catalog to a stable, non-null
 * array and bundles it with the draft/applied state, so the orchestrator only
 * holds one value instead of memoizing the descriptors itself.
 */
export function useTableAdvancedFilters({
  domain,
  scope,
  descriptors,
  applied,
  onApplied,
  override,
  onOverrideCleared,
  hidden,
  pageFilter,
  liveApply,
  redirect,
}: UseTableAdvancedFiltersArgs): TableAdvancedFiltersState {
  const resolvedDescriptors = useMemo(
    () => (descriptors ?? []).filter((descriptor) => !hidden?.includes(descriptor.name)),
    [descriptors, hidden],
  )
  const pageFilterName = pageFilter?.name
  const stateDescriptors = useMemo(
    () => resolvedDescriptors.filter((descriptor) => descriptor.name !== pageFilterName),
    [resolvedDescriptors, pageFilterName],
  )
  const filters = useAdvancedFilters({
    domain,
    scope,
    descriptors: stateDescriptors,
    applied,
    onApplied,
    override,
    onOverrideCleared,
    liveApply,
    redirect,
  })

  return { descriptors: resolvedDescriptors, filters: pageFilter ? withPageFilter(filters, pageFilter) : filters }
}

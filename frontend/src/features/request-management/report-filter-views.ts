import type {
  RequestReportCategory,
  RequestReportFilterPayload,
  RequestReportOperator,
  RequestReportSite,
} from '@/features/request-management/report-api'
import type { ReportFilterViewFilters } from '@/features/request-management/report-filter-views-api'
import type { RequestReportFormValues } from '@/features/request-management/request-report-schema'
import {
  reconcileCategoryKeys,
  reconcileOperatorKeys,
  reconcileSiteKeys,
} from '@/features/request-management/use-request-report-filters'

/** The lists the report currently offers, against which a saved filter is applied. */
export interface ReportFilterViewOptions {
  categories: RequestReportCategory[]
  operators: RequestReportOperator[]
  sites: RequestReportSite[]
}

/**
 * What a saved filter keeps (spec 0454 D-2): the APPLIED payload, already
 * normalized (an operator/site list is absent when it means "every one"),
 * without the period.
 */
export function toReportFilterViewFilters(payload: RequestReportFilterPayload): ReportFilterViewFilters {
  return {
    category_keys: payload.category_keys,
    row_mode: payload.row_mode,
    operator_keys: payload.operator_keys ?? null,
    site_keys: payload.site_keys ?? null,
  }
}

/**
 * The applied filters once a saved one is picked (D-3): categories, rows,
 * operators and sites replaced, the period untouched. `null` becomes every
 * key the report offers; keys the actor cannot see (a filter shared by
 * someone with a wider scope) are dropped by the same reconciles the page
 * runs on load, which fall back to "every one" when nothing survives.
 */
export function applyReportFilterView(
  current: RequestReportFormValues,
  saved: ReportFilterViewFilters,
  options: ReportFilterViewOptions,
): RequestReportFormValues {
  const next: RequestReportFormValues = {
    ...current,
    category_keys: saved.category_keys,
    row_mode: saved.row_mode,
    operator_keys: saved.operator_keys ?? options.operators.map((operator) => operator.key),
    site_keys: saved.site_keys ?? options.sites.map((site) => site.key),
  }

  return reconcileSiteKeys(
    reconcileOperatorKeys(reconcileCategoryKeys(next, options.categories), options.operators),
    options.sites,
  )
}

/** Same members, any order; `null` only matches `null`. */
function sameKeys(a: string[] | null, b: string[] | null): boolean {
  if (a === null || b === null) {
    return a === b
  }
  return a.length === b.length && a.every((key) => b.includes(key))
}

/** True when the saved filter is exactly the selection on screen (its row is marked active). */
export function isSameReportFilterView(a: ReportFilterViewFilters, b: ReportFilterViewFilters): boolean {
  return (
    a.row_mode === b.row_mode &&
    sameKeys(a.category_keys, b.category_keys) &&
    sameKeys(a.operator_keys, b.operator_keys) &&
    sameKeys(a.site_keys, b.site_keys)
  )
}

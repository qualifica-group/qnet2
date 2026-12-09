/**
 * The two ways to read the statistics (user request 2026-12-04), which are
 * also the two shapes of the report file: a block of rows per category, or
 * one row per person with a column per category x indicator. Kept apart from
 * `report-api.ts` so a suite that mocks the API still gets the real list.
 */
export const REPORT_LAYOUTS = ['category', 'person'] as const
export type RequestReportLayout = (typeof REPORT_LAYOUTS)[number]

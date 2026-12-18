/**
 * Tints of the stat tiles (spec 0122 D-2, compacted on user request
 * 2026-12-15): ONE map of constants, dark variant included, so a tile never
 * hand-rolls its colours. `strip` paints the left strip and the slim meter,
 * `icon` the small label icon (AA against the tile's muted tint).
 */

export type TimeEntryKpiTone = 'sky' | 'emerald' | 'violet' | 'rose' | 'amber'

export interface TimeEntryKpiToneClasses {
  strip: string
  icon: string
}

export const TIME_ENTRY_KPI_TONE_CLASSES: Record<TimeEntryKpiTone, TimeEntryKpiToneClasses> = {
  sky: { strip: 'bg-sky-500 dark:bg-sky-400', icon: 'text-sky-700 dark:text-sky-300' },
  emerald: { strip: 'bg-emerald-500 dark:bg-emerald-400', icon: 'text-emerald-700 dark:text-emerald-300' },
  violet: { strip: 'bg-violet-500 dark:bg-violet-400', icon: 'text-violet-700 dark:text-violet-300' },
  rose: { strip: 'bg-rose-500 dark:bg-rose-400', icon: 'text-rose-700 dark:text-rose-300' },
  amber: { strip: 'bg-amber-500 dark:bg-amber-400', icon: 'text-amber-700 dark:text-amber-300' },
}

/** Anomaly pill tints (over/under target), same source as the tile map (D-2). */
export const TIME_ENTRY_ANOMALY_PILL_CLASSES = {
  over: 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200',
  under: 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
} as const

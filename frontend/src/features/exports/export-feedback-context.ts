import { createContext, useContext } from 'react'
import type { ExportRun } from '@/features/exports/types'

/** Width the "Esporta dati" sheet opens at (form and progress alike) until the user resizes it. */
export const EXPORT_SHEET_DEFAULT_WIDTH = 448

/** Where the "Esporta dati" sheet remembers its width. */
export const EXPORT_SHEET_STORAGE_KEY = 'sheet-width:exports'

/** What the export modal says once the start answered (spec 0465). */
export type ExportOutcome =
  | { phase: 'downloaded'; exportRun: ExportRun }
  | { phase: 'background'; exportRun: ExportRun }
  | { phase: 'failed'; message: string }

export interface ExportFeedbackApi {
  /** Opens the modal on "preparing"; `openMyExports` is the router navigation the modal button runs. */
  begin: (openMyExports: () => void) => void
  /** Shows the outcome; false when the user already closed the modal (the caller tells it with a toast). */
  settle: (outcome: ExportOutcome) => boolean
}

export const ExportFeedbackContext = createContext<ExportFeedbackApi | null>(null)

/** The export modal of the app, or null outside its provider (tests, isolated renders). */
export function useExportFeedback(): ExportFeedbackApi | null {
  return useContext(ExportFeedbackContext)
}

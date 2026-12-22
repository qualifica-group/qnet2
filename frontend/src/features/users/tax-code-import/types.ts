export interface TaxCodeImportSummary {
  rows: number
  added: number
  replaced: number
  unchanged: number
  skipped: number
}

export interface TaxCodeImportChange {
  /** File row number, header = 1. */
  row: number
  user_id: number
  name: string
  /** Null when the user had no tax code. */
  old: string | null
  new: string
}

export interface TaxCodeImportIssue {
  row: number
  /** As written in the file. */
  user_id: string
  name: string
  message: string
}

/** Envelope `data` of POST /users/tax-codes/import (spec 0468 data_contract). */
export interface TaxCodeImportResult {
  applied: boolean
  summary: TaxCodeImportSummary
  changes: TaxCodeImportChange[]
  issues: TaxCodeImportIssue[]
}

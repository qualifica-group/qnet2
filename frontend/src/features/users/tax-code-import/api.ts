import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { TaxCodeImportResult } from '@/features/users/tax-code-import/types'

/** `dryRun` previews the changes without writing; false writes the valid rows. */
export async function importUserTaxCodes(file: File, dryRun: boolean): Promise<TaxCodeImportResult> {
  const body = new FormData()
  body.append('file', file)
  body.append('dry_run', dryRun ? '1' : '0')
  const { data } = await apiClient.post<ApiResponse<TaxCodeImportResult>>('/users/tax-codes/import', body)
  return data.data
}

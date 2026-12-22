import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import type { TaxCodeImportResult } from '@/features/users/tax-code-import/types'

interface PreviewTableProps {
  label: string
  headers: string[]
  rows: { key: number; cells: ReactNode[] }[]
}

function PreviewTable({ label, headers, rows }: PreviewTableProps) {
  return (
    <div className="max-h-56 overflow-auto rounded-md border bg-card">
      <table className="w-full text-xs" aria-label={label}>
        <thead className="sticky top-0 bg-surface text-left">
          <tr>
            {headers.map((header) => (
              <th key={header} scope="col" className="px-2 py-1 font-medium">
                {header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map(({ key, cells }) => (
            <tr key={key} className="border-t align-top">
              {cells.map((cell, index) => (
                <td key={headers[index]} className="px-2 py-1">
                  {cell}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

/** What the file would write: counts, codes to write (old and new) and rows left out with their reason. */
export function TaxCodeImportPreview({ result }: { result: TaxCodeImportResult }) {
  const { t } = useTranslation()
  const { summary, changes, issues } = result
  const changesTitle = t('users.taxCodeImport.changesTitle', { count: changes.length })
  const issuesTitle = t('users.taxCodeImport.issuesTitle', { count: issues.length })

  const figures = [
    { label: t('users.taxCodeImport.summary.rows'), value: summary.rows },
    { label: t('users.taxCodeImport.summary.added'), value: summary.added },
    { label: t('users.taxCodeImport.summary.replaced'), value: summary.replaced },
    { label: t('users.taxCodeImport.summary.unchanged'), value: summary.unchanged },
    { label: t('users.taxCodeImport.summary.skipped'), value: summary.skipped },
  ]

  return (
    <div className="flex min-h-0 flex-col gap-3">
      <dl className="grid grid-cols-1 gap-x-3 gap-y-0.5 text-xs sm:grid-cols-2">
        {figures.map(({ label, value }) => (
          <div key={label} className="flex justify-between gap-2 border-b py-1">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium tabular-nums">{value}</dd>
          </div>
        ))}
      </dl>
      {issues.length > 0 ? (
        <div className="flex flex-col gap-1">
          <p className="text-xs font-medium text-destructive" role="alert">
            {issuesTitle}
          </p>
          <PreviewTable
            label={issuesTitle}
            headers={[t('users.taxCodeImport.columns.row'), t('users.taxCodeImport.columns.user'), t('users.taxCodeImport.columns.reason')]}
            rows={issues.map((issue) => ({ key: issue.row, cells: [issue.row, `${issue.name} (${issue.user_id || '-'})`, issue.message] }))}
          />
        </div>
      ) : null}
      {changes.length > 0 ? (
        <div className="flex flex-col gap-1">
          <p className="text-xs font-medium">{changesTitle}</p>
          <PreviewTable
            label={changesTitle}
            headers={[t('users.taxCodeImport.columns.user'), t('users.taxCodeImport.columns.old'), t('users.taxCodeImport.columns.new')]}
            rows={changes.map((change) => ({ key: change.row, cells: [`${change.name} (${change.user_id})`, change.old ?? '-', change.new] }))}
          />
        </div>
      ) : (
        <p className="rounded-md border bg-surface px-2 py-1.5 text-xs" role="status">
          {t('users.taxCodeImport.nothingToWrite')}
        </p>
      )}
    </div>
  )
}

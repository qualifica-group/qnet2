import { useTranslation } from 'react-i18next'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import type { FilePreviewSheet } from '@/features/file-preview/types'

function SheetTable({ sheet }: { sheet: FilePreviewSheet }) {
  const { t } = useTranslation()

  if (sheet.rows.length === 0) {
    return <p className="text-xs text-muted-foreground">{t('filePreview.emptySheet')}</p>
  }

  return (
    <div className="flex min-w-0 flex-col gap-1.5">
      {sheet.truncated ? (
        <p role="status" className="text-xs text-muted-foreground">
          {t('filePreview.sheetTruncated')}
        </p>
      ) : null}
      <div className="max-h-[calc(100vh-20rem)] min-h-40 overflow-auto rounded-lg border bg-card">
        <table className="w-max min-w-full border-collapse text-xs">
          <tbody>
            {sheet.rows.map((cells, row) => (
              <tr key={row} className="border-b last:border-b-0">
                <th scope="row" className="sticky left-0 bg-surface px-2 py-1 text-right font-normal text-muted-foreground">
                  {row + 1}
                </th>
                {cells.map((value, column) => (
                  <td key={column} className="max-w-64 truncate border-l px-2 py-1" title={value}>
                    {value}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}

interface FilePreviewSheetsProps {
  sheets: FilePreviewSheet[]
  truncated: boolean
}

/** Cells of a spreadsheet read by the backend (spec 0437): one tab per sheet, row numbers on the left. */
export function FilePreviewSheets({ sheets, truncated }: FilePreviewSheetsProps) {
  const { t } = useTranslation()
  const first = sheets[0]

  if (!first) {
    return <p className="text-xs text-muted-foreground">{t('filePreview.emptySheet')}</p>
  }

  return (
    <div className="flex min-w-0 flex-col gap-2">
      {truncated ? (
        <p role="status" className="text-xs text-muted-foreground">
          {t('filePreview.sheetsTruncated')}
        </p>
      ) : null}
      {sheets.length === 1 ? (
        <SheetTable sheet={first} />
      ) : (
        <Tabs defaultValue="0">
          <TabsList className="max-w-full overflow-x-auto">
            {sheets.map((sheet, index) => (
              <TabsTrigger key={index} value={String(index)}>
                {sheet.name}
              </TabsTrigger>
            ))}
          </TabsList>
          {sheets.map((sheet, index) => (
            <TabsContent key={index} value={String(index)} className="min-w-0">
              <SheetTable sheet={sheet} />
            </TabsContent>
          ))}
        </Tabs>
      )}
    </div>
  )
}

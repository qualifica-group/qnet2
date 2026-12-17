import { useCallback, useMemo, useRef, useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { AlertCircle, CheckCircle2, Loader2, type LucideIcon } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet'
import {
  EXPORT_SHEET_DEFAULT_WIDTH,
  EXPORT_SHEET_STORAGE_KEY,
  ExportFeedbackContext,
  type ExportFeedbackApi,
  type ExportOutcome,
} from '@/features/exports/export-feedback-context'
import { useWaitForExportRun } from '@/features/exports/use-wait-for-export-run'

type ExportFeedbackState = { phase: 'preparing' } | ExportOutcome

const PHASE_ICON: Record<ExportFeedbackState['phase'], { icon: LucideIcon; className: string }> = {
  preparing: { icon: Loader2, className: 'animate-spin text-muted-foreground' },
  downloaded: { icon: CheckCircle2, className: 'text-primary' },
  // Same look as "preparing": the file is still being made, only elsewhere.
  background: { icon: Loader2, className: 'animate-spin text-muted-foreground' },
  failed: { icon: AlertCircle, className: 'text-destructive' },
}

/**
 * The one "Esporta dati" sheet every export shows (spec 0465), the same as the
 * table export's: "preparing" while the file is made, then the download or the
 * failure. A background run looks the same, with a line saying the user may
 * close it: whoever waits still gets the download, whoever closes gets the
 * notification and finds the file in "I miei export".
 */
export function ExportFeedbackProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<ExportFeedbackState | null>(null)
  // Read by settle(), which runs in a mutation callback after renders: a ref avoids a stale "open".
  const openRef = useRef(false)
  const openMyExportsRef = useRef<() => void>(() => undefined)

  const close = useCallback(() => {
    openRef.current = false
    setState(null)
  }, [])

  const api = useMemo<ExportFeedbackApi>(
    () => ({
      begin: (openMyExports) => {
        openMyExportsRef.current = openMyExports
        openRef.current = true
        setState({ phase: 'preparing' })
      },
      settle: (outcome) => {
        if (!openRef.current) return false
        setState(outcome)
        return true
      },
    }),
    [],
  )

  // A background run the user keeps waiting for still ends in the download.
  const waitingRunId = state?.phase === 'background' ? state.exportRun.id : null
  useWaitForExportRun(waitingRunId, api.settle)

  const openMyExports = useCallback(() => {
    close()
    openMyExportsRef.current()
  }, [close])

  return (
    <ExportFeedbackContext.Provider value={api}>
      {children}
      <ExportFeedbackSheet state={state} onClose={close} onOpenMyExports={openMyExports} />
    </ExportFeedbackContext.Provider>
  )
}

interface ExportFeedbackSheetProps {
  state: ExportFeedbackState | null
  onClose: () => void
  onOpenMyExports: () => void
}

function ExportFeedbackSheet({ state, onClose, onOpenMyExports }: ExportFeedbackSheetProps) {
  const { t } = useTranslation()
  const phase = state?.phase ?? 'preparing'
  const { icon: Icon, className: iconClassName } = PHASE_ICON[phase]
  // A background run reads exactly like the preparing one, plus the line saying it goes on without the user.
  const titlePhase = phase === 'background' ? 'preparing' : phase
  const description =
    state?.phase === 'failed'
      ? state.message
      : state?.phase === 'downloaded'
        ? t('exports.feedback.downloaded.description', { file: state.exportRun.original_filename })
        : t('exports.feedback.preparing.description')
  const offersMyExports = phase === 'downloaded' || phase === 'background'

  return (
    <Sheet open={state !== null} onOpenChange={(open) => (open ? undefined : onClose())}>
      <SheetContent className="gap-0" defaultWidth={EXPORT_SHEET_DEFAULT_WIDTH} storageKey={EXPORT_SHEET_STORAGE_KEY}>
        <SheetHeader>
          <SheetTitle>{t('exports.title')}</SheetTitle>
          <SheetDescription>{t('exports.feedback.subtitle')}</SheetDescription>
        </SheetHeader>

        <div className="flex flex-1 flex-col gap-4 overflow-auto p-4">
          <div role="status" className="flex items-start gap-3 rounded-lg border bg-card p-3">
            <Icon aria-hidden="true" className={`mt-0.5 size-4 shrink-0 ${iconClassName}`} />
            <div className="flex min-w-0 flex-col gap-1">
              <p className="text-sm font-medium">{t(`exports.feedback.${titlePhase}.title`)}</p>
              <p className="text-sm text-muted-foreground">{description}</p>
              {phase === 'background' ? (
                <p className="text-sm">{t('exports.feedback.background.description')}</p>
              ) : null}
            </div>
          </div>

          <div className="flex justify-end gap-2">
            {offersMyExports ? (
              <Button type="button" variant="secondary" onClick={onOpenMyExports}>
                {t('exports.openMyExports')}
              </Button>
            ) : null}
            <Button type="button" onClick={onClose}>
              {t('exports.feedback.close')}
            </Button>
          </div>
        </div>
      </SheetContent>
    </Sheet>
  )
}

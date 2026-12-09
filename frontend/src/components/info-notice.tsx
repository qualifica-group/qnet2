import type { ReactNode } from 'react'
import { Info } from 'lucide-react'

/**
 * An always-visible informational band inside a form: something the operator
 * must know before saving (e.g. one record per parent category, spec 0411 /
 * 0437). Announced politely to assistive tech as a status.
 */
export function InfoNotice({ children }: { children: ReactNode }) {
  return (
    <div
      role="status"
      className="flex items-start gap-2 rounded-lg border border-primary/30 bg-primary/5 px-3 py-2.5 text-sm text-foreground"
    >
      <Info className="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
      <span>{children}</span>
    </div>
  )
}

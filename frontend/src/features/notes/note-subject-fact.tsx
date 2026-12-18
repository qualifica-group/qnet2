import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { avatarInitials } from '@/components/avatar-initials'
import { badgeColorClass } from '@/features/table/cell-renderers'
import { NOTE_SUBJECT_FACT_VISUALS, type NoteSubjectFactKey } from '@/features/notes/note-subject-visuals'
import { formatDate } from '@/lib/formatting/date-display'
import { cn } from '@/lib/utils'

const PHONE_KEYS: ReadonlySet<NoteSubjectFactKey> = new Set(['phone', 'referent_phone'])
const EMAIL_KEYS: ReadonlySet<NoteSubjectFactKey> = new Set(['email', 'referent_email'])

export interface NoteSubjectFactProps {
  factKey: NoteSubjectFactKey
  value: string
  label: string
}

/**
 * One highlight of the record card (spec 0466 D-9): a tinted icon tile (the
 * referent gets its initials), a small label and the value. Phone and email
 * are click-to-call / click-to-mail (D-7); the scheme is fixed here, never
 * taken from the value.
 */
export function NoteSubjectFact({ factKey, value, label }: NoteSubjectFactProps) {
  const { icon: Icon, tone } = NOTE_SUBJECT_FACT_VISUALS[factKey]
  const text = factKey === 'due_date' ? formatDate(value) : value
  const href = contactHref(factKey, value)

  return (
    <div className="flex max-w-full min-w-0 items-center gap-1.5" title={`${label}: ${text}`}>
      {factKey === 'referent' ? (
        <Avatar size="sm" className="shrink-0">
          <AvatarFallback className={badgeColorClass(tone)}>{avatarInitials(value)}</AvatarFallback>
        </Avatar>
      ) : (
        <span className={cn('flex size-5 shrink-0 items-center justify-center rounded', badgeColorClass(tone))}>
          <Icon className="size-3" aria-hidden="true" />
        </span>
      )}
      <div className="min-w-0">
        <dt className="text-[10px] leading-tight font-medium tracking-wide text-muted-foreground uppercase">{label}</dt>
        <dd className="truncate text-xs leading-tight font-semibold text-foreground">
          {href ? (
            <a href={href} className="text-primary underline-offset-2 hover:underline">
              {text}
            </a>
          ) : (
            text
          )}
        </dd>
      </div>
    </div>
  )
}

function contactHref(factKey: NoteSubjectFactKey, value: string): string | null {
  if (PHONE_KEYS.has(factKey)) {
    const dialable = value.replace(/[^\d+]/g, '')
    return dialable === '' ? null : `tel:${dialable}`
  }

  return EMAIL_KEYS.has(factKey) ? `mailto:${encodeURIComponent(value.trim()).replace('%40', '@')}` : null
}

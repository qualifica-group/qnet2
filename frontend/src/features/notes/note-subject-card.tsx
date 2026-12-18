import { useTranslation } from 'react-i18next'
import { Skeleton } from '@/components/ui/skeleton'
import { NoteSubjectFact } from '@/features/notes/note-subject-fact'
import {
  NOTE_SUBJECT_BADGE_KEYS,
  NOTE_SUBJECT_ENTITY_ICONS,
  NOTE_SUBJECT_FALLBACK_ICON,
  type NoteSubjectFactKey,
} from '@/features/notes/note-subject-visuals'
import { useNoteSubject } from '@/features/notes/use-note-subject'
import { WorkflowStatusBadge } from '@/features/workflow-statuses/workflow-status-badge'

export interface NoteSubjectCardProps {
  entityType: string
  entityId: number | null
  quoteId: number | null
}

/**
 * Spec 0466: the record a notes dialog is open on (kind, name, status,
 * anagrafica, referent...), so the operator always knows what they are
 * writing about. Renders nothing on error: the thread below must stay usable.
 *
 * `min-w-0` on the outer element is load-bearing: DialogContent is a CSS grid,
 * and a grid item defaults to `min-width: auto`, so a long title would widen
 * the dialog past the viewport.
 */
export function NoteSubjectCard({ entityType, entityId, quoteId }: NoteSubjectCardProps) {
  const { t } = useTranslation()
  const { data, isPending, isError } = useNoteSubject(entityType, entityId, quoteId)

  if (entityId === null || isError) {
    return null
  }

  if (isPending) {
    return (
      <div className="min-w-0 border-b bg-surface px-5 py-2" aria-busy="true">
        <div className="flex items-center gap-2.5 rounded-lg border bg-card p-2.5 shadow-sm">
          <Skeleton className="size-7 rounded-md" />
          <div className="flex flex-1 flex-col gap-1">
            <Skeleton className="h-3 w-16" />
            <Skeleton className="h-4 w-2/3" />
          </div>
        </div>
      </div>
    )
  }

  const knownEntity = entityType in NOTE_SUBJECT_ENTITY_ICONS
  const EntityIcon = NOTE_SUBJECT_ENTITY_ICONS[entityType] ?? NOTE_SUBJECT_FALLBACK_ICON
  const statuses = data.fields.filter((field) => NOTE_SUBJECT_BADGE_KEYS.has(field.key))
  const facts = data.fields.filter((field) => !NOTE_SUBJECT_BADGE_KEYS.has(field.key))

  return (
    <div className="min-w-0 border-b bg-surface px-5 py-2">
      <section
        aria-label={t('notes.subject.label')}
        className="min-w-0 rounded-lg border border-l-[3px] border-l-primary bg-card p-2.5 shadow-sm"
      >
        <div className="flex min-w-0 items-center gap-2.5">
          <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-primary text-primary-foreground shadow-sm">
            <EntityIcon className="size-4" aria-hidden="true" />
          </span>
          <div className="min-w-0 flex-1">
            {knownEntity ? (
              <p className="text-[10px] leading-tight font-semibold tracking-wider text-primary uppercase">
                {t(`notes.subject.types.${entityType}`)}
              </p>
            ) : null}
            <p className="line-clamp-2 text-sm leading-snug font-semibold break-words" title={data.title}>
              {data.title}
            </p>
          </div>
          {statuses.length > 0 ? (
            <div className="flex max-w-[40%] shrink-0 flex-col items-end gap-0.5">
              {statuses.map((field) => (
                <span key={field.key} title={t(`notes.subject.fields.${field.key}`)} className="max-w-full">
                  <span className="sr-only">{`${t(`notes.subject.fields.${field.key}`)}: `}</span>
                  <WorkflowStatusBadge name={field.value} color={field.color ?? null} className="max-w-full" />
                </span>
              ))}
            </div>
          ) : null}
        </div>
        {facts.length > 0 ? (
          <dl className="mt-2 flex flex-wrap gap-x-4 gap-y-1.5 border-t pt-2">
            {facts.map((field) => (
              <NoteSubjectFact
                key={field.key}
                factKey={field.key as NoteSubjectFactKey}
                value={field.value}
                label={t(`notes.subject.fields.${field.key}`)}
              />
            ))}
          </dl>
        ) : null}
      </section>
    </div>
  )
}

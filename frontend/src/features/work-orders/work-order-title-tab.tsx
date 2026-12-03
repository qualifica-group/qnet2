import { useEffect, useId, useRef, type KeyboardEvent, type ReactNode } from 'react'
import { useController } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Check, Loader2, Pencil, X } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { TABS_LIST_CLASS, TABS_TRIGGER_CLASS } from '@/components/ui/tabs'
import { InlineSavedNotice } from '@/components/record-form/inline-editor-footer'
import { useInlineSavedNotice } from '@/components/record-form/use-inline-pick-commit'
import { useResourcePermissions } from '@/features/authorization/permissions'
import { useOutsidePointerDismiss } from '@/hooks/use-outside-pointer-dismiss'
import { cn } from '@/lib/utils'
import type { WorkOrderDetailEditor } from '@/features/work-orders/use-work-order-inline-edit'

/** The form field the tab edits: it shares the detail's single open editor with the Info rows. */
const TITLE_FIELD = 'title'

/** Set a little apart from the strip, like the legacy's last "tab" (user directive 2026-11-16). */
const FRAME_CLASS = 'w-auto max-w-full sm:ml-4'

interface WorkOrderTitleTabProps {
  title: string
  /** Brings back the Info tab, like the legacy title button. */
  onSelect: () => void
  /** The detail's in-place editor; absent, the title only displays. */
  editor?: WorkOrderDetailEditor
}

/**
 * The work order title at the end of the tab strip. Not a Radix tab (it opens
 * no panel of its own), so it borrows the strip's classes to read the same.
 * With the field editable, a pencil (on hover with a mouse, always on touch)
 * turns it into the title's input, as the legacy "Gestione commessa" did
 * (user directive 2026-12-03): Enter or the check saves, Esc or the cross
 * cancels, a blank title goes back to the automatic one (spec 0215 D-2).
 */
export function WorkOrderTitleTab({ editor, ...props }: WorkOrderTitleTabProps) {
  return editor ? <EditableTitleTab editor={editor} {...props} /> : <TitleTabFrame {...props} />
}

interface TitleTabFrameProps {
  title: string
  onSelect: () => void
  /** After the title, inside the tab frame: the saved notice and the pencil. */
  trailing?: ReactNode
}

function TitleTabFrame({ title, onSelect, trailing }: TitleTabFrameProps) {
  return (
    <div className={cn(TABS_LIST_CLASS, FRAME_CLASS, 'group flex-nowrap')}>
      <button
        type="button"
        data-state="active"
        title={title}
        onClick={onSelect}
        className={cn(TABS_TRIGGER_CLASS, 'max-w-xs min-w-0 shrink')}
      >
        <span className="truncate">{title}</span>
      </button>
      {trailing}
    </div>
  )
}

function EditableTitleTab({ title, onSelect, editor }: Required<WorkOrderTitleTabProps>) {
  const { t } = useTranslation()
  const { inline } = editor
  const permission = useResourcePermissions().field(TITLE_FIELD)
  const isEditing = inline.editingField === TITLE_FIELD
  const savedNotice = useInlineSavedNotice(isEditing, inline.isSaving)
  // Never mid-save, so the PATCH in flight keeps its editor and its error.
  const outsidePointer = useOutsidePointerDismiss(isEditing && !inline.isSaving, inline.dismiss)

  if (isEditing) {
    return (
      <div className={cn(FRAME_CLASS, 'min-w-0')} onPointerDownCapture={outsidePointer.onPointerDownCapture}>
        <TitleEditor editor={editor} />
      </div>
    )
  }

  const editable = permission.editable && !permission.disabled
  const label = t('workOrders.form.title')

  return (
    <TitleTabFrame
      title={title}
      onSelect={onSelect}
      trailing={
        <>
          {savedNotice ? <InlineSavedNotice /> : null}
          {editable ? (
            <Button
              type="button"
              variant="ghost"
              size="icon-xs"
              className="shrink-0 text-muted-foreground pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 focus-visible:opacity-100"
              aria-label={t('common.inlineEdit.edit', { field: label })}
              disabled={inline.isSaving}
              onClick={() => inline.start(TITLE_FIELD)}
            >
              <Pencil className="size-3.5" aria-hidden="true" />
            </Button>
          ) : null}
        </>
      }
    />
  )
}

function TitleEditor({ editor }: { editor: WorkOrderDetailEditor }) {
  const { t } = useTranslation()
  const { form, inline } = editor
  const { field, fieldState } = useController({ control: form.control, name: TITLE_FIELD })
  const editorRef = useRef<HTMLDivElement>(null)
  const errorId = useId()
  const error = fieldState.error?.message ?? inline.error

  // Moves focus into the input that just replaced the title (DOM sync only).
  useEffect(() => {
    editorRef.current?.querySelector('input')?.focus()
  }, [])

  const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'Enter') {
      event.preventDefault()
      inline.save()
    } else if (event.key === 'Escape') {
      event.preventDefault()
      inline.cancel()
    }
  }

  return (
    <div ref={editorRef} className="flex min-w-0 flex-col gap-1">
      <div className="flex items-center gap-1">
        <Input
          {...field}
          autoComplete="off"
          aria-label={t('workOrders.form.title')}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? errorId : undefined}
          placeholder={t('workOrders.form.titlePlaceholder')}
          disabled={inline.isSaving}
          onKeyDown={handleKeyDown}
          className="h-7 w-full min-w-0 text-xs sm:w-80 md:text-xs"
        />
        <Button
          type="button"
          variant="ghost"
          size="icon-xs"
          aria-label={inline.cancelLabel}
          disabled={inline.isSaving}
          onClick={inline.cancel}
        >
          <X className="size-3.5" aria-hidden="true" />
        </Button>
        <Button
          type="button"
          size="icon-xs"
          aria-label={inline.confirmLabel}
          disabled={inline.isSaving}
          onClick={inline.save}
        >
          {inline.isSaving ? (
            <Loader2 className="size-3.5 animate-spin" aria-hidden="true" />
          ) : (
            <Check className="size-3.5" aria-hidden="true" />
          )}
        </Button>
      </div>
      {error ? (
        <p id={errorId} role="alert" className="text-xs font-medium text-destructive">
          {error}
        </p>
      ) : null}
    </div>
  )
}

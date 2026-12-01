import { useEffect, useMemo, useRef, useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { Loader2, Send, UserPlus } from 'lucide-react'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import { NoteQuoteScopeSelect } from '@/features/notes/note-quote-scope-select'
import { Form, FormControl, FormField, FormItem, FormMessage } from '@/components/ui/form'
import { applyServerValidationErrors } from '@/features/auth/form-errors'
import { RichTextEditor } from '@/components/rich-text/rich-text-editor'
import { RICH_TEXT_NOTE_TEXT_MAX } from '@/components/rich-text/rich-text-constants'
import {
  buildNoteComposerSchema,
  CHARACTER_COUNTER_THRESHOLD,
  type NoteComposerFormValues,
} from '@/features/notes/note-composer-schema'
import { isPayloadTooLargeError } from '@/components/rich-text/rich-text-errors'
import { extractMentionIds, getVisibleTextLength } from '@/features/notes/note-rich-text'
import { MentionOutsideConfirmDialog } from '@/features/notes/mention-outside-confirm-dialog'
import { MentionOutsideSummary } from '@/features/notes/mention-outside-summary'
import { mentionsErrorMessage, useMentionOutside } from '@/features/notes/use-mention-outside'
import { useNoteMentionExtension } from '@/features/notes/use-note-mention-extension'
import { useCreateNote, useUpdateNote } from '@/features/notes/use-note-mutations'
import { QUOTE_SCOPED_MENTION_ROLES } from '@/features/notes/types'
import type { MentionableUser, MentionOutsideMeta, Note, NoteMutationResult, NoteQuoteRef } from '@/features/notes/types'

/** Hoistato: un `[]` inline creerebbe un riferimento nuovo a ogni render. */
const NO_QUOTES: NoteQuoteRef[] = []

export interface NoteComposerProps {
  entityType: string
  entityId: number
  /** Root note id to reply under. Omit to compose a new root note. */
  parentId?: number
  /** Note being edited; when set the composer is pre-filled and PATCHes on submit. */
  editingNote?: Note
  /** Called after a successful reply/edit submit, so the caller closes the inline composer. */
  onDone?: () => void
  /** Cancels an inline reply/edit composer. The root composer has none. */
  onCancel?: () => void
  autoFocus?: boolean
  /** Le Offerte selezionabili come destinazione; vuoto = nessun selettore. */
  quotes?: NoteQuoteRef[]
  /** Destinazione preselezionata (il filtro attivo, o l'Offerta del dettaglio). */
  defaultQuoteId?: number | null
  /** Dettaglio Offerta: destinazione fissa, nessuna scelta da offrire. */
  lockQuote?: boolean
  /** Reply: l'Offerta della root, che la risposta eredita (spec 0441 D-2). */
  parentQuote?: NoteQuoteRef | null
  /** Spec 0353: `meta.mention_outside` del thread; con `allowed` compare l'interruttore "Menziona chiunque". */
  mentionOutside?: MentionOutsideMeta
  /** Spec 0353: chiamata dopo un salvataggio che ha aggiunto persone al record, cosi' l'host ricarica il dettaglio. */
  onMembersAdded?: () => void
}

/**
 * Single write surface for the three note-authoring flows (new root, reply,
 * edit — data_contract `POST/PATCH /api/notes`): the shared `RichTextEditor`
 * (D-11) plus a submit button. `mentions` is never separate state — it is
 * derived at submit time straight from the mention nodes the body HTML
 * actually holds (D-7/D-12), so a mention deleted from the doc drops out on
 * its own.
 */
export function NoteComposer({
  entityType,
  entityId,
  parentId,
  editingNote,
  onDone,
  onCancel,
  autoFocus,
  quotes = NO_QUOTES,
  defaultQuoteId = null,
  lockQuote = false,
  parentQuote = null,
  mentionOutside,
  onMembersAdded,
}: NoteComposerProps) {
  const { t } = useTranslation()
  // Spec 0085 D-4: una reply eredita SEMPRE il contesto della root, quindi qui
  // non si sceglie nulla — il server ignorerebbe comunque un `quote_id` diverso.
  const [quoteTarget, setQuoteTarget] = useState<number | 'general'>(defaultQuoteId ?? 'general')
  const createNote = useCreateNote(entityType, entityId)
  const updateNote = useUpdateNote(entityType, entityId)
  const pending = createNote.isPending || updateNote.isPending
  const existingMentionIds = useMemo(() => editingNote?.mentions.map((mention) => mention.id), [editingNote])
  const outside = useMentionOutside({ entityType, entityId, mentionOutside, existingMentionIds })
  const mentionExtension = useNoteMentionExtension({ entityType, entityId, source: outside.source })
  const editorContainerRef = useRef<HTMLDivElement | null>(null)
  // Spec 0441 D-5: i valori in attesa della conferma del popup.
  const [pendingValues, setPendingValues] = useState<NoteComposerFormValues | null>(null)
  const targetQuote = editingNote
    ? editingNote.quote
    : parentId
      ? parentQuote
      : (quotes.find((quote) => quote.id === quoteTarget) ?? null)
  // Spec 0441 D-2: un ruolo che vive su un'Offerta richiede una nota indirizzata a un'Offerta.
  const canMentionOutside =
    outside.allowed && (outside.role === null || !QUOTE_SCOPED_MENTION_ROLES.includes(outside.role) || targetQuote !== null)

  const form = useForm<NoteComposerFormValues>({
    resolver: zodResolver(buildNoteComposerSchema(t)),
    defaultValues: { body: editingNote?.body ?? null },
  })

  // RichTextEditor (D-11) isn't a form control the browser can autofocus by
  // attribute: it exposes a contentEditable `role="textbox"` inside its own
  // subtree, so autofocus is a DOM lookup once that subtree is mounted.
  useEffect(() => {
    if (!autoFocus) {
      return
    }
    editorContainerRef.current?.querySelector<HTMLElement>('[role="textbox"]')?.focus()
    // eslint-disable-next-line react-hooks/exhaustive-deps -- intentional: focus once, on mount only.
  }, [])

  /** Spec 0353 D-9: toast con i nomi aggiunti e ricarica del dettaglio dell'host. */
  const announceEnlisted = (enlistedIds: number[], candidates: MentionableUser[]) => {
    if (enlistedIds.length === 0 || !outside.role) {
      return
    }
    const names = candidates.filter((user) => enlistedIds.includes(user.id)).map((user) => user.label)
    toast.success(t(`notes.mentionOutside.enlisted.${outside.role}`, { names: names.join(', ') }))
    onMembersAdded?.()
  }

  const submitNote = async (values: NoteComposerFormValues) => {
    // Step 1: derive the wire body/mentions from what the editor actually holds
    // Step 2: dispatch create or update depending on the composer's mode
    // Step 3: on success, reset the draft (root only) and notify the caller
    // Step 4: on a 422, map it onto the body field with the accessible triad
    const body = values.body ?? ''
    const mentions = extractMentionIds(body)
    const addedCandidates = outside.outsidersIn(body)
    try {
      let result: NoteMutationResult | undefined
      if (editingNote) {
        result = await updateNote.mutateAsync({ noteId: editingNote.id, payload: { body, mentions } })
      } else {
        result = await createNote.mutateAsync({
          entity_type: entityType,
          entity_id: entityId,
          body,
          parent_id: parentId,
          mentions,
          // Spec 0085: la chiave viaggia SOLO quando c'e' davvero un'Offerta
          // di destinazione. Su una reply il server la ignora comunque (eredita
          // dalla root, D-4), e "generale" e' gia' il significato della sua
          // assenza — mandare `null` esplicito direbbe la stessa cosa con una
          // chiave in piu' su ogni nota di ogni opportunita' senza offerte.
          ...(!parentId && quoteTarget !== 'general' ? { quote_id: quoteTarget } : {}),
        })
        form.reset({ body: null })
      }
      announceEnlisted(result?.enlistedUserIds ?? [], addedCandidates)
      outside.reset()
      onDone?.()
    } catch (error) {
      // The editor content is never reset here (only on success, above): a
      // rejected save — 422, 413 or anything else — leaves the draft (and any
      // pasted image) in place so the user can trim it and retry.
      const mentionsMessage = mentionsErrorMessage(error)
      if (mentionsMessage) {
        form.setError('body', { message: mentionsMessage })
      }
      if (applyServerValidationErrors(error, form.setError, ['body'])) {
        return
      }
      if (isPayloadTooLargeError(error)) {
        form.setError('body', {
          message: t('richText.errors.payloadTooLarge', {
            defaultValue: 'Le immagini sono troppo pesanti per il salvataggio: riduci o rimuovi qualche immagine.',
          }),
        })
        return
      }
      form.setError('body', {
        message: t('notes.composer.genericError', { defaultValue: "Invio non riuscito. Riprova." }),
      })
    }
  }

  // Spec 0441 D-5: chi non vede il record passa prima dal popup di conferma.
  const handleSubmit = form.handleSubmit((values) =>
    outside.allowed && outside.outsidersIn(values.body).length > 0 ? setPendingValues(values) : submitNote(values),
  )

  const confirmPending = () => {
    const values = pendingValues
    setPendingValues(null)
    if (values) {
      void submitNote(values)
    }
  }

  const bodyValue = useWatch({ control: form.control, name: 'body' })
  const outsiders = outside.outsidersIn(bodyValue)
  const remainingCharacters = RICH_TEXT_NOTE_TEXT_MAX - getVisibleTextLength(bodyValue)

  return (
    <Form {...form}>
      <form onSubmit={handleSubmit} className="flex flex-col gap-2">
        <FormField
          control={form.control}
          name="body"
          render={({ field }) => (
            <FormItem>
              <div ref={editorContainerRef}>
                <FormControl>
                  <RichTextEditor
                    value={field.value}
                    onChange={field.onChange}
                    extraExtensions={mentionExtension}
                    placeholder={t('notes.composer.placeholder', {
                      defaultValue: 'Scrivi una nota, usa @ per menzionare un collega…',
                    })}
                    disabled={pending}
                    minHeight="compact"
                  />
                </FormControl>
              </div>
              <FormMessage />
            </FormItem>
          )}
        />
        <MentionOutsideSummary outsiders={outsiders} role={outside.role} />
        <MentionOutsideConfirmDialog
          open={pendingValues !== null}
          outsiders={outsiders}
          role={outside.role}
          quoteCode={targetQuote?.code ?? null}
          onCancel={() => setPendingValues(null)}
          onConfirm={confirmPending}
        />
        <div className="flex flex-wrap items-center justify-end gap-2">
          {/* Destinazione: solo sulle root (una reply eredita, D-4) e solo se
              c'e' davvero una scelta da fare (non sul dettaglio Offerta). */}
          {!parentId && !editingNote && !lockQuote ? (
            <NoteQuoteScopeSelect
              value={quoteTarget}
              // Il selettore parla il vocabolario completo (`all` incluso), la
              // destinazione no: senza `includeAll` quel ramo non e' raggiungibile.
              onChange={(scope) => {
                const next = scope === 'all' ? 'general' : scope
                setQuoteTarget(next)
                // Una nota generale non aggiunge nessuno (spec 0441 D-2): l'interruttore si spegne.
                if (next === 'general') {
                  outside.reset()
                }
              }}
              quotes={quotes}
              label={t('notes.scope.targetLabel')}
              className="mr-auto h-8 w-auto min-w-40 text-xs"
            />
          ) : null}
          <p className="mr-auto text-[11px] text-muted-foreground">
            {remainingCharacters <= CHARACTER_COUNTER_THRESHOLD
              ? t('notes.composer.charactersLeft', {
                  defaultValue: '{{count}} caratteri rimasti',
                  count: remainingCharacters,
                })
              : t('notes.composer.hint', {
                  defaultValue: 'Digita @ per menzionare un collega',
                })}
          </p>
          {canMentionOutside ? (
            <Button
              type="button"
              variant={outside.enabled ? 'default' : 'secondary'}
              size="sm"
              aria-pressed={outside.enabled}
              onClick={outside.toggle}
              disabled={pending}
            >
              <UserPlus className="size-3.5" aria-hidden="true" />
              {t('notes.mentionOutside.toggle')}
            </Button>
          ) : null}
          {onCancel ? (
            <Button type="button" variant="ghost" size="sm" onClick={onCancel} disabled={pending}>
              {t('common.cancel')}
            </Button>
          ) : null}
          <Button type="submit" size="sm" disabled={pending || !bodyValue}>
            {pending ? (
              <Loader2 className="size-3.5 animate-spin" aria-hidden="true" />
            ) : (
              <Send className="size-3.5" aria-hidden="true" />
            )}
            {editingNote
              ? t('notes.composer.save', { defaultValue: 'Salva' })
              : t('notes.composer.send', { defaultValue: 'Invia' })}
          </Button>
        </div>
      </form>
    </Form>
  )
}

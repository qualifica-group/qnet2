import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { fetchNoteSubject } from '@/features/notes/api'
import { notesKeys } from '@/features/notes/query-keys'
import type { NoteSubject } from '@/features/notes/types'

/** Spec 0466: the record card of an open notes dialog; idle while the dialog is closed (`entityId` null). */
export function useNoteSubject(entityType: string, entityId: number | null, quoteId: number | null) {
  return useQuery<NoteSubject, AxiosError>({
    queryKey: notesKeys.subject(entityType, entityId ?? 0, quoteId),
    queryFn: () => fetchNoteSubject(entityType, entityId as number, quoteId),
    enabled: entityId !== null,
  })
}

import {
  BriefcaseBusiness,
  Building2,
  CalendarClock,
  FileText,
  Hash,
  ListTodo,
  Mail,
  MessagesSquare,
  Phone,
  Receipt,
  ShoppingCart,
  Store,
  Target,
  Truck,
  UserRound,
  type LucideIcon,
} from 'lucide-react'
import type { NoteSubjectFieldKey } from '@/features/notes/types'

/** Facts shown as a status badge beside the title rather than as a highlight. */
export const NOTE_SUBJECT_BADGE_KEYS: ReadonlySet<NoteSubjectFieldKey> = new Set(['status', 'quote_status'])

export type NoteSubjectFactKey = Exclude<NoteSubjectFieldKey, 'status' | 'quote_status'>

/**
 * Icon and color token (the shared badge palette, `BADGE_COLOR_CLASSES`) of
 * each highlight: one hue per kind of fact, so the eye finds the anagrafica,
 * the referent or the deadline without reading the labels.
 */
export const NOTE_SUBJECT_FACT_VISUALS: Record<NoteSubjectFactKey, { icon: LucideIcon; tone: string }> = {
  due_date: { icon: CalendarClock, tone: 'amber' },
  quote: { icon: FileText, tone: 'indigo' },
  opportunity: { icon: Target, tone: 'pink' },
  work_order: { icon: BriefcaseBusiness, tone: 'teal' },
  registry: { icon: Building2, tone: 'blue' },
  vat_number: { icon: Hash, tone: 'slate' },
  phone: { icon: Phone, tone: 'emerald' },
  email: { icon: Mail, tone: 'emerald' },
  referent: { icon: UserRound, tone: 'violet' },
  referent_phone: { icon: Phone, tone: 'emerald' },
  referent_email: { icon: Mail, tone: 'emerald' },
  supplier: { icon: Truck, tone: 'orange' },
  customer: { icon: Store, tone: 'blue' },
  registries: { icon: Building2, tone: 'blue' },
}

/** Icon of the host record kind, by notes `entity_type` slug (`config/notes.php`). */
export const NOTE_SUBJECT_ENTITY_ICONS: Readonly<Record<string, LucideIcon>> = {
  'request-management': Target,
  'enrollee-management': Target,
  tasks: ListTodo,
  'work-orders': BriefcaseBusiness,
  'proforma-requests': Receipt,
  registries: Building2,
  referents: UserRound,
  'purchase-requests': ShoppingCart,
}

/** Shown for a slug with no icon of its own (and then no kind label either). */
export const NOTE_SUBJECT_FALLBACK_ICON: LucideIcon = MessagesSquare

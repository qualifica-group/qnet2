/**
 * Contracts of the in-app guides for the assistant (spec 0456, frozen).
 */
import type { HelpGuide } from '@/features/help/types'

/** One entry of the index the chat sends with every message: the guides the person can see. */
export interface GuideIndexEntry {
  /** Kebab-case guide key, as in `HELP_GUIDE_KEYS`. */
  key: string
  title: string
  group: string
  /** Menu path, e.g. `Produzione > Commesse`. */
  path: string
}

/**
 * The guides exported for the backend: both locales hold the same keys. `version` changes only when
 * the shape does; a frontend test fails when the file is not in step with the content.
 */
export interface GuideBundle {
  version: 1
  locales: Record<'it' | 'en', Record<string, HelpGuide>>
}

/** File types the chat may offer in the attach button, from the configuration the server exposes. */
export type AttachmentKind = 'sheet' | 'image' | 'document' | 'audio'

import type { GuideIndexEntry } from '@/features/ai-assistant/guide-contracts'

/** Frozen data contract of spec 0347 (`GET/POST /api/ai-assistant/*`). */
export const AI_MENTION_MODULE_KEYS = [
  'companies',
  'company-sites',
  'referents',
  'registries',
  'leads',
  'opportunities',
  'campaigns',
  'quotes',
  'work-orders',
  'projects',
  'tasks',
  'products',
  'invoices',
  'purchase-invoices',
  'purchase-orders',
  'purchase-requests',
  'contracts',
  'users',
] as const

export type AiMentionModule = (typeof AI_MENTION_MODULE_KEYS)[number]

export type AiMessageRole = 'user' | 'assistant'

export type AiDriverName = 'openai' | 'anthropic' | 'openrouter'

export interface AiConversation {
  id: number
  title: string
  last_message_at: string | null
  created_at: string
}

export interface AiConversationDetail extends AiConversation {
  messages: AiMessage[]
  /** The turn that is not final yet, so a reloaded page resumes the polling (0433). */
  active_turn?: AiTurn | null
  /** The newest turn when it is closed and has a preview: the chat shows its closed card again (0433). */
  last_turn?: AiTurn | null
  /** True once the conversation was summarized the configured number of times: the chat offers a new one (D-5). */
  propose_new_conversation?: boolean
}

export interface AiMessageMention {
  module: AiMentionModule
  id: number
  label: string
}

/**
 * What the server read of a spreadsheet attachment (ticket 20): every sheet within `max_rows` rows for the whole file.
 * `sheet` names the sheets read, `truncated` when one was cut by the limit, `other_sheets` counts the sheets not read.
 */
export interface AiSheetTruncation {
  sheet: string
  rows_shown: number
  max_rows: number
  truncated: boolean
  /** Sheets not read; on files saved when only the first sheet was read, the sheets after it. */
  other_sheets?: number
  /** Names of the sheets cut by the row limit; absent on files saved before the multi-sheet reading. */
  truncated_sheets?: string[]
  /** Names of the sheets the row limit left out entirely; absent on files saved before the multi-sheet reading. */
  unread_sheets?: string[]
}

export interface AiMessageAttachment {
  id: number
  original_name: string
  mime_type: string
  size: number
  /** Only for a spreadsheet. */
  sheet?: AiSheetTruncation | null
}

export interface AiMessage {
  id: number
  role: AiMessageRole
  content: string
  mentions: AiMessageMention[]
  attachments: AiMessageAttachment[]
  model: string | null
  input_tokens: number | null
  output_tokens: number | null
  created_at: string
}

export interface AiAssistantLimits {
  max_message_chars: number
  guide_max_chars: number
  max_mentions: number
  max_files: number
  max_file_size_kb: number
  /** False only when the maximum number of files is zero: sheets are always allowed (ticket 20). */
  accepts_attachments: boolean
  accepted_mimes: string[]
  /** Extensions of the sheets the server reads (`xlsx`, `xls`, `csv`). */
  accepted_extensions: string[]
  /** Rows of a sheet the assistant reads. */
  sheet_max_rows: number
  /** How often the browser reads the state of a running turn (0433, D-15). */
  poll_interval_ms: number
}

export interface AiAssistantConfig {
  /** Surfaces switched on by the server env (D-16), both off by default. */
  floating_enabled: boolean
  page_enabled: boolean
  configured: boolean
  driver: AiDriverName | null
  model: string | null
  limits: AiAssistantLimits
  mention_modules: AiMentionModule[]
  /** Text and three suggestions of the empty screen, in the language of the user (ticket 10). */
  empty_screen?: { text: string; suggestions: string[] }
}

/** What GET /auth/me/ai-restrictions answers: the actions the AI may not do for the person (empty: none). */
export interface AiRestrictions {
  forbidden: ('read' | 'create' | 'update' | 'delete')[]
}

export interface AiConversationsPage {
  items: AiConversation[]
  pagination: {
    total: number
    offset: number
    limit: number
    total_pages: number
  }
}

/** A mention picked in the composer, sent as `mentions[N][module|id]`. */
export interface AiMentionInput {
  module: AiMentionModule
  id: number
  label: string
}

export interface SendAiMessageInput {
  content: string
  mentions: AiMentionInput[]
  files: File[]
  pageGuideKey: string | null
  pageGuideText: string | null
  /** The guides the person can see (spec 0456); the assistant reads one by key. */
  guideIndex?: GuideIndexEntry[]
  locale: 'it' | 'en'
}

export type AiTurnStatus =
  | 'queued'
  | 'running'
  | 'awaiting_confirmation'
  | 'completed'
  | 'failed'
  | 'cancelled'
  | 'limit_reached'

export type AiTurnStepTool = 'search_operations' | 'list_records' | 'run_read_code' | 'prepare_write'

export interface AiTurnStep {
  index: number
  tool: AiTurnStepTool
  /** Short label already translated by the server in the language of the turn. */
  label: string
  state: 'running' | 'done' | 'failed'
}

/** The fixed error codes of a turn; the list is also what the UI checks a server code against. */
export const AI_TURN_ERROR_CODES = [
  'model_unavailable',
  'key_rejected',
  'model_bad_request',
  'model_price_missing',
  'connector_unavailable',
  'link_lost',
  'too_many_steps',
  'turn_timeout',
  'stream_error',
  'switched_off',
  'limit_person',
  'limit_total',
  'limit_function',
  'limit_blocked',
  'internal',
] as const

export type AiTurnErrorCode = (typeof AI_TURN_ERROR_CODES)[number]

export type AiPreviewState = 'open' | 'confirmed' | 'cancelled' | 'expired' | 'rejected' | 'uncertain' | 'stale' | 'restricted'

export type AiPreviewOutcome = 'succeeded' | 'rejected' | 'uncertain' | 'expired' | 'cancelled' | 'stale' | 'restricted'

/**
 * What became of one action of a group preview (ADR 0030): `sent` is a write that went through,
 * `uncertain` one whose answer was lost, `not_sent` every other way out, with the connector code of the reason.
 */
export type AiPreviewActionState = 'sent' | 'not_sent' | 'uncertain'

export interface AiPreviewAction {
  /** Position in the group, from 1, in the order of the preview. */
  number: number
  state: AiPreviewActionState
  /** Connector code of the reason when the action did not start; never shown as it is. */
  code: string | null
}

/** What the chat shows of a preview: the structured view the connector sends for this channel, per action the title and the values; no note of the connector. */
export interface AiPreviewView {
  actions: AiPreviewViewAction[]
  /** The distinct consequences of the group, each shown once. */
  consequences: string[]
  /** Warnings of the connector, such as a possible duplicate. */
  warnings: string[]
  /** Why the preview cannot be confirmed; null when it can. */
  blocked_reason: string | null
}

export interface AiPreviewViewAction {
  title: string
  /** The values that will be written, as plain text. */
  rows: AiPreviewViewRow[]
}

export interface AiPreviewViewRow {
  label: string
  value: string
}

export interface AiPreview {
  /** The only thing sent back by confirm and cancel. */
  id: string
  /** False when the connector lacks required data: the preview can be read but not confirmed. */
  confirmable: boolean
  /** Markdown from the connector (record, fields before and after, effects), never model text. */
  content: string
  /** Null when the connector sent no structured view: the card then shows `content`. */
  view?: AiPreviewView | null
  expires_at: string
  state: AiPreviewState
  outcome: AiPreviewOutcome | null
  /** Set only after a group was confirmed: one entry per action, in the order of the preview. */
  actions?: AiPreviewAction[] | null
}

export interface AiTurnLimit {
  /** Instant of the next reset of the limit that stopped the turn. */
  resets_at: string
  /** Name of the function whose limit stopped the turn; null for the limit of the person or the company. */
  function_name: string | null
}

export interface AiTurn {
  id: number
  conversation_id: number
  status: AiTurnStatus
  user_message_id: number
  /** Partial text while `running`, final text once the turn is closed. */
  assistant_text: string
  assistant_message: AiMessage | null
  steps: AiTurnStep[]
  /** The open preview, or the last one of the turn (0433). Connector content, never model text. */
  preview: AiPreview | null
  queue_position: number | null
  error_code: AiTurnErrorCode | null
  error_message: string | null
  /** Set when a spending limit stopped the turn and told when it resets; null for a limit at zero and for turns saved before. */
  limit?: AiTurnLimit | null
  created_at: string
  updated_at: string
  finished_at: string | null
}

/** Answer of `POST /conversations/{id}/messages` (202): the saved message and the queued turn. */
export interface AiMessageStarted {
  user_message: AiMessage
  turn: AiTurn
}

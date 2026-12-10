/**
 * Contracts of the assistant improvements (spec 0456, frozen), aligned with the backend value objects.
 * They sit next to the types of spec 0433 (`types.ts`) and replace them when the tickets that own the
 * settings page and the catalog views switch over. Prices are dollars per million tokens, as strings;
 * dates are ISO-8601; contexts are raw token counts (the "128K" format belongs to the UI).
 */

export type AiService = 'openrouter' | 'anthropic' | 'openai'

/** Input types a model accepts; sheets and CSV are converted to text by the server and need no entry. */
export type ModelInput = 'text' | 'document' | 'image' | 'audio'

export interface ModelPrices {
  input: string | null
  output: string | null
  cache_read: string | null
  cache_write: string | null
  reasoning: string | null
}

/** One model of a service, same shape for the three services (`ModelDescriptor`). */
export interface ModelDescriptor {
  id: string
  /** Name without the family. */
  name: string
  family: string
  released_at: string | null
  context_length: number
  max_output_tokens: number | null
  inputs: ModelInput[]
  /** Empty: the model takes no reasoning level. */
  reasoning_levels: string[]
  reasoning_default: string | null
  reasoning_required: boolean
  /** Null: not known (a reserve the catalog does not list). */
  supports_tools: boolean | null
  prices: ModelPrices
  /** OpenRouter only: tool-calling use in the last 7 days; null elsewhere or when the ranking is unavailable. */
  tool_usage_7d: number | null
  /** OpenRouter only: position in the weekly trend; null elsewhere. */
  trend_rank: number | null
}

export interface ModelFamily {
  name: string
  model_count: number
  latest_release_at: string | null
}

/** One provider that serves a model on OpenRouter (`ModelProviderDescriptor`). */
export interface ModelProvider {
  name: string
  tag: string
  latency_ms: number | null
  throughput_tps: number | null
  uptime_pct: number | null
  quantization: string | null
  zdr: boolean
  prices: ModelPrices
}

/** `GET /ai-assistant/catalog/families?service=` and `.../models?service=&family=` and `.../providers?service=openrouter&model=`. */
export interface CatalogFamiliesResponse {
  items: ModelFamily[]
  cached_at: string
}

export interface CatalogModelsResponse {
  items: ModelDescriptor[]
  cached_at: string
  /** OpenRouter ranking: source line to show, and why the usage column may be empty. */
  ranking: { available: boolean; source: string | null; updated_at: string | null }
}

/** Whether the speed figures of the list arrived (`ProviderSpeedStatus` of the backend). */
export type ProviderSpeed = 'available' | 'no_key' | 'unavailable'

export interface CatalogProvidersResponse {
  items: ModelProvider[]
  speed: ProviderSpeed
}

export type ModelSort = 'cost' | 'released_at' | 'trend'

/** A credential as the API shows it: never the key, only whether one is saved. */
export interface ServiceCredentialStatus {
  present: boolean
  last_four: string | null
  updated_at: string | null
  updated_by: { id: number; name: string } | null
}

export type InstructionSectionKey =
  | 'role'
  | 'constraints'
  | 'context'
  | 'format'
  | 'examples'
  | 'avoid'
  | 'success_criteria'

export interface EmptyScreen {
  text: string
  /** Exactly three. */
  suggestions: [string, string, string]
}

export interface DirectModelPrice {
  service: Exclude<AiService, 'openrouter'>
  model_id: string
  prices: Omit<ModelPrices, 'reasoning'> & { reasoning: string | null }
}

export type OperatingParameterType = 'int' | 'float'

/** The definition the backend declares; the "Avanzate" form is drawn from these, field by field. */
export interface OperatingParameterDefinition {
  /** Path under the assistant configuration, e.g. `agent.max_turn_seconds`. */
  name: string
  type: OperatingParameterType
  default: number
  min: number
  max: number
  unit: string
  group: string
}

export type WriteClass = 'creazione' | 'modifica' | 'eliminazione'

/** Write policy sent to the connector (frozen contract of 10/12/2026): Italian keys, integers only. */
export interface WritePolicy {
  soglia: Record<WriteClass, number>
  finestra_ms: number
  gruppo_massimo: number
  limite_ora: Record<WriteClass, number>
  limite_giorno: Record<WriteClass, number>
}

/** Settings of spec 0456 as `GET /ai-assistant/settings` returns them (the fields of `types.ts` stay). */
export interface AiAssistantSettingsV2 {
  service: AiService
  credentials: Record<AiService, ServiceCredentialStatus>
  /** Main model; the id of the model of the active service. */
  model_id: string
  /** Up to four, in order, all of the active service. */
  fallback_model_ids: string[]
  /** Null: the model takes none, or the default of the model. */
  reasoning_effort: string | null
  /** OpenRouter only. Null: the fastest provider at the moment. */
  preferred_provider: string | null
  direct_prices: DirectModelPrice[]
  instruction_sections: Partial<Record<InstructionSectionKey, string>>
  /** Null: the chat shows its own texts. */
  empty_screen: EmptyScreen | null
  write_policy: WritePolicy
  /** Ceilings of the connector; null when it cannot be reached. */
  write_policy_caps: WritePolicy | null
  operating_parameter_definitions: OperatingParameterDefinition[]
  /** Saved values only; a name left out takes its default. */
  operating_parameters: Record<string, number>
  floating_enabled: boolean
  page_enabled: boolean
}

/**
 * Payload of `PUT /ai-assistant/settings`: only the keys present change. A key left empty or absent in
 * `api_keys` keeps the saved one; `remove_api_keys` removes. Validation errors are Laravel 422 `errors`.
 */
export interface UpdateAiAssistantSettingsV2Payload {
  service?: AiService
  api_keys?: Partial<Record<AiService, string>>
  remove_api_keys?: AiService[]
  model_id?: string
  fallback_model_ids?: string[]
  reasoning_effort?: string | null
  preferred_provider?: string | null
  direct_prices?: DirectModelPrice[]
  instruction_sections?: Partial<Record<InstructionSectionKey, string>>
  /** Restores the default text of the listed sections. */
  reset_instruction_sections?: InstructionSectionKey[]
  empty_screen?: EmptyScreen | null
  write_policy?: WritePolicy
  operating_parameters?: Record<string, number>
  floating_enabled?: boolean
  page_enabled?: boolean
}

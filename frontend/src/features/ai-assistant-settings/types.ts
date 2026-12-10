import type { AdvancedSectionData } from '@/features/ai-assistant-settings/sections/advanced/types'
import type { EmptyScreenSectionData } from '@/features/ai-assistant-settings/sections/empty-screen/types'
import type { FallbacksSectionData } from '@/features/ai-assistant-settings/sections/fallbacks/types'
import type { GeneralSectionData } from '@/features/ai-assistant-settings/sections/general/types'
import type { InstructionsSectionData } from '@/features/ai-assistant-settings/sections/instructions/types'
import type { ModelSectionData } from '@/features/ai-assistant-settings/sections/model/types'
import type { ProviderSectionData } from '@/features/ai-assistant-settings/sections/provider/types'
import type { ReasoningSectionData } from '@/features/ai-assistant-settings/sections/reasoning/types'
import type { RoutingSectionData } from '@/features/ai-assistant-settings/sections/routing/types'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'
import type { WritesSectionData } from '@/features/ai-assistant-settings/sections/writes/types'

/** Contracts of `/api/ai-assistant/settings[/{section}]` and of the catalog routes (spec 0433, ticket 03), super-admin only. */

/** The sections of the page, in the order the backend answers them; the data of each is typed in its own folder. */
export interface AiSettingsSections {
  general: GeneralSectionData
  service: ServiceSectionData
  model: ModelSectionData
  fallbacks: FallbacksSectionData
  reasoning: ReasoningSectionData
  provider: ProviderSectionData
  routing: RoutingSectionData
  instructions: InstructionsSectionData
  empty_screen: EmptyScreenSectionData
  writes: WritesSectionData
  advanced: AdvancedSectionData
}

export type AiSettingsSectionKey = keyof AiSettingsSections

export interface AiAssistantSettings {
  sections: AiSettingsSections
  updated_at: string | null
  updated_by: { id: number; name: string } | null
}

/** Prices are dollars per million tokens, as strings. */
export interface AiModelPricing {
  prompt: string | null
  completion: string | null
  input_cache_read: string | null
  request: string | null
}

export interface AiModelOption {
  id: string
  name: string
  context_length: number
  pricing: AiModelPricing
  selected: boolean
}

export interface AiModelsPage {
  items: AiModelOption[]
  pagination: { total: number | null; offset: number; limit: number }
}

export interface AiModelProvider {
  name: string
  tag: string
  zdr: boolean
  uptime_pct: number | null
  throughput_tps: number | null
  latency_ms: number | null
  pricing: Pick<AiModelPricing, 'prompt' | 'completion' | 'input_cache_read'>
}

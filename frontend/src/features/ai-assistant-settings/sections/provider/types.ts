import type { AiService } from '@/features/ai-assistant-settings/contracts'
import type { DataCollection } from '@/features/ai-assistant-settings/sections/routing/types'

/** Data of the provider section: the preference, and what the list of providers depends on. */
export interface ProviderSectionData {
  /** Tag of the preferred provider; null is "Fastest at the moment". */
  preferred_provider: string | null
  service: AiService
  /** The saved main model, whose providers the grid lists. */
  model_id: string
  zdr: boolean
  data_collection: DataCollection
}

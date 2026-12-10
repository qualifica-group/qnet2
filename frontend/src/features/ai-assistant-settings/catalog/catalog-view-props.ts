import type { AiService, ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

/** What every service view receives: the chosen main model and the way to choose another. */
export interface CatalogViewProps {
  service: AiService
  selectedModelId: string | null
  onSelectModel: (model: ModelDescriptor) => void
}

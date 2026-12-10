import type { AiService } from '@/features/ai-assistant-settings/contracts'

/** Data of the model section: the main model and the service whose catalog is shown (read only here). */
export interface ModelSectionData {
  model_id: string
  service: AiService
}

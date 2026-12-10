import type { ComponentType } from 'react'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'
import { ServiceModelsView } from '@/features/ai-assistant-settings/catalog/service-models-view'
import type { AiService } from '@/features/ai-assistant-settings/contracts'

/** The view of each service: the same grids over the catalog of that service (OpenRouter alone has usage columns). */
export const CATALOG_VIEWS: Record<AiService, ComponentType<CatalogViewProps>> = {
  openrouter: ServiceModelsView,
  anthropic: ServiceModelsView,
  openai: ServiceModelsView,
}

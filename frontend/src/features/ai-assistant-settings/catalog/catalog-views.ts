import type { ComponentType } from 'react'
import { CatalogViewPlaceholder } from '@/features/ai-assistant-settings/catalog/catalog-view-placeholder'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'
import { OpenRouterCatalogView } from '@/features/ai-assistant-settings/catalog/openrouter-catalog-view'
import type { AiService } from '@/features/ai-assistant-settings/contracts'

/** The view of each service: the Anthropic and OpenAI entries are replaced by the tickets that build those views. */
export const CATALOG_VIEWS: Record<AiService, ComponentType<CatalogViewProps>> = {
  openrouter: OpenRouterCatalogView,
  anthropic: CatalogViewPlaceholder,
  openai: CatalogViewPlaceholder,
}

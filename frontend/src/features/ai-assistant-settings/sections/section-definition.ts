import type { ComponentType } from 'react'
import type { AiSettingsSectionKey, AiSettingsSections } from '@/features/ai-assistant-settings/types'

/** A section of the page: it gets its own data and saves itself; `Extra` are the props the page adds for a section that needs them. */
export type SectionComponent<K extends AiSettingsSectionKey, Extra = object> = ComponentType<{ data: AiSettingsSections[K] } & Extra>

/** Whether the chain has unsaved models, kept by the page: the chain reports it, the service section reads it (a service change deletes them). */
export interface ChainDirtyState {
  chainDirty: boolean
  onChainDirtyChange: (dirty: boolean) => void
}

import type { ComponentType } from 'react'
import type { AiSettingsSectionKey, AiSettingsSections } from '@/features/ai-assistant-settings/types'

/** A section of the page: it gets its own data and saves itself. */
export type SectionComponent<K extends AiSettingsSectionKey> = ComponentType<{ data: AiSettingsSections[K] }>

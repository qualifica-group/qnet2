import type { ReactNode } from 'react'
import { AdvancedSection } from '@/features/ai-assistant-settings/sections/advanced/advanced-section'
import { EmptyScreenSection } from '@/features/ai-assistant-settings/sections/empty-screen/empty-screen-section'
import { FallbacksSection } from '@/features/ai-assistant-settings/sections/fallbacks/fallbacks-section'
import { GeneralSection } from '@/features/ai-assistant-settings/sections/general/general-section'
import { InstructionsSection } from '@/features/ai-assistant-settings/sections/instructions/instructions-section'
import { ModelSection } from '@/features/ai-assistant-settings/sections/model/model-section'
import { ProviderSection } from '@/features/ai-assistant-settings/sections/provider/provider-section'
import { ReasoningSection } from '@/features/ai-assistant-settings/sections/reasoning/reasoning-section'
import { RoutingSection } from '@/features/ai-assistant-settings/sections/routing/routing-section'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { ServiceSection } from '@/features/ai-assistant-settings/sections/service/service-section'
import { WritesSection } from '@/features/ai-assistant-settings/sections/writes/writes-section'
import type { AiSettingsSectionKey, AiSettingsSections } from '@/features/ai-assistant-settings/types'

interface SectionEntry {
  key: AiSettingsSectionKey
  render: (sections: AiSettingsSections) => ReactNode
}

function entry<K extends AiSettingsSectionKey>(key: K, Component: SectionComponent<K>): SectionEntry {
  return { key, render: (sections) => <Component key={key} data={sections[key]} /> }
}

/** The sections of the page, in the order shown: the service comes first, everything else depends on it. A new section is one line here. */
export const SETTINGS_SECTIONS: SectionEntry[] = [
  entry('service', ServiceSection),
  entry('general', GeneralSection),
  entry('model', ModelSection),
  entry('fallbacks', FallbacksSection),
  entry('reasoning', ReasoningSection),
  entry('provider', ProviderSection),
  entry('routing', RoutingSection),
  entry('instructions', InstructionsSection),
  entry('empty_screen', EmptyScreenSection),
  entry('writes', WritesSection),
  entry('advanced', AdvancedSection),
]

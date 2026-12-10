import type { ReactNode } from 'react'
import { AdvancedSection } from '@/features/ai-assistant-settings/sections/advanced/advanced-section'
import { ChainSection } from '@/features/ai-assistant-settings/sections/chain/chain-section'
import { EmptyScreenSection } from '@/features/ai-assistant-settings/sections/empty-screen/empty-screen-section'
import { GeneralSection } from '@/features/ai-assistant-settings/sections/general/general-section'
import { InstructionsSection } from '@/features/ai-assistant-settings/sections/instructions/instructions-section'
import { RoutingSection } from '@/features/ai-assistant-settings/sections/routing/routing-section'
import type { ChainDirtyState, SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { ServiceSection } from '@/features/ai-assistant-settings/sections/service/service-section'
import { WritesSection } from '@/features/ai-assistant-settings/sections/writes/writes-section'
import type { AiSettingsSectionKey, AiSettingsSections } from '@/features/ai-assistant-settings/types'

interface SectionEntry {
  key: AiSettingsSectionKey
  render: (sections: AiSettingsSections, chain: ChainDirtyState) => ReactNode
}

function entry<K extends AiSettingsSectionKey>(key: K, Component: SectionComponent<K>): SectionEntry {
  return { key, render: (sections) => <Component key={key} data={sections[key]} /> }
}

/** The sections of the page, in the order shown: the service comes first, everything else depends on it. A new section is one line here. */
export const SETTINGS_SECTIONS: SectionEntry[] = [
  { key: 'service', render: (sections, { chainDirty }) => <ServiceSection key="service" data={sections.service} chainDirty={chainDirty} /> },
  entry('general', GeneralSection),
  // The chain is cleared when the service changes: remounting drops the models chosen and not saved
  { key: 'chain', render: (sections, { onChainDirtyChange }) => <ChainSection key={`chain-${sections.service.service}`} data={sections.chain} onDirtyChange={onChainDirtyChange} /> },
  entry('routing', RoutingSection),
  entry('instructions', InstructionsSection),
  entry('empty_screen', EmptyScreenSection),
  entry('writes', WritesSection),
  entry('advanced', AdvancedSection),
]

import type { GuideIndexEntry } from '@/features/ai-assistant/guide-contracts'
import type { HelpVisibleGuide } from '@/features/help/help-visible-guides'

/** Longest title, group or path the backend accepts (`GuideIndexEntry::TEXT_MAX`). */
export const GUIDE_INDEX_TEXT_MAX = 160

const MENU_PATH_SEPARATOR = ' > '

function clip(text: string): string {
  return text.slice(0, GUIDE_INDEX_TEXT_MAX)
}

/**
 * The index sent with every message: the guides the person can see, from the menu already filtered by
 * permissions, in menu order. A guide with no menu group (top-level modules, `general`) is its own group.
 */
export function buildGuideIndex(guides: readonly HelpVisibleGuide[]): GuideIndexEntry[] {
  return guides.map((guide) => ({
    key: guide.key,
    title: clip(guide.label),
    group: clip(guide.groupLabel ?? guide.label),
    path: clip([guide.groupLabel, ...guide.parentLabels, guide.label].filter((label) => label !== null).join(MENU_PATH_SEPARATOR)),
  }))
}

import { describe, expect, it } from 'vitest'
import { buildGuideIndex, GUIDE_INDEX_TEXT_MAX } from '@/features/ai-assistant/guide-index'
import type { HelpVisibleGuide } from '@/features/help/help-visible-guides'

function visible(overrides: Partial<HelpVisibleGuide>): HelpVisibleGuide {
  return { key: 'work-orders', label: 'Commesse', route: '/work-orders', groupLabel: 'Produzione', groupIcon: null, icon: null, parentLabels: [], ...overrides }
}

describe('buildGuideIndex', () => {
  it('maps the visible guides to key, title, group and menu path', () => {
    expect(buildGuideIndex([visible({})])).toEqual([
      { key: 'work-orders', title: 'Commesse', group: 'Produzione', path: 'Produzione > Commesse' },
    ])
  })

  it('puts the parent module of a nested guide in the menu path', () => {
    const entries = buildGuideIndex([
      visible({ key: 'imports', label: 'Importazioni', groupLabel: 'Marketing Leads', parentLabels: ['Leads'] }),
    ])

    expect(entries[0]).toEqual({ key: 'imports', title: 'Importazioni', group: 'Marketing Leads', path: 'Marketing Leads > Leads > Importazioni' })
  })

  it('uses the title as group and path of a top-level guide, and for the general guide', () => {
    const entries = buildGuideIndex([
      visible({ key: 'general', label: 'Guida generale', route: null, groupLabel: null }),
      visible({ key: 'dashboard', label: 'Dashboard', groupLabel: null }),
    ])

    expect(entries).toEqual([
      { key: 'general', title: 'Guida generale', group: 'Guida generale', path: 'Guida generale' },
      { key: 'dashboard', title: 'Dashboard', group: 'Dashboard', path: 'Dashboard' },
    ])
  })

  it('keeps the menu order and cuts each text to the size the backend accepts', () => {
    const long = 'x'.repeat(GUIDE_INDEX_TEXT_MAX + 50)
    const entries = buildGuideIndex([visible({ key: 'a', label: long }), visible({ key: 'b' })])

    expect(entries.map((entry) => entry.key)).toEqual(['a', 'b'])
    expect(entries[0].title).toHaveLength(GUIDE_INDEX_TEXT_MAX)
    expect(entries[0].path).toHaveLength(GUIDE_INDEX_TEXT_MAX)
  })
})

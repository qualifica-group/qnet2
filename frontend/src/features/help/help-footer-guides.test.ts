import { describe, expect, it } from 'vitest'
import { HELP_GUIDE_KEYS } from '@/features/help/help-guide-keys'
import { resolveCurrentHelpGuideKey } from '@/features/help/help-current-guide'
import { footerHelpGuides } from '@/features/help/help-footer-guides'

const translate = (key: string) => key

describe('footerHelpGuides', () => {
  it('lists the sidebar-footer pages, which are not in the menu tree, with their own guide key', () => {
    const guides = footerHelpGuides(translate)

    expect(guides.map(({ key, route, label }) => ({ key, route, label }))).toEqual([
      { key: 'notifications', route: '/notifications', label: 'navigation.notifications' },
      { key: 'exports', route: '/exports', label: 'navigation.exports' },
      { key: 'settings', route: '/settings', label: 'navigation.settings' },
    ])
    for (const guide of guides) {
      expect(HELP_GUIDE_KEYS).toContain(guide.key)
    }
  })

  it('makes the current-page guide resolve on those pages instead of falling back to general', () => {
    const guides = footerHelpGuides(translate)

    expect(resolveCurrentHelpGuideKey(guides, '/settings')).toBe('settings')
    expect(resolveCurrentHelpGuideKey(guides, '/notifications')).toBe('notifications')
    expect(resolveCurrentHelpGuideKey(guides, '/exports')).toBe('exports')
  })
})

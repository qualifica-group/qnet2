import type { HelpVisibleGuide } from '@/features/help/help-visible-guides'

export const NOTIFICATIONS_ROUTE = '/notifications'
export const EXPORTS_ROUTE = '/exports'
export const SETTINGS_ROUTE = '/settings'

/** Pages opened from the sidebar footer: not in the menu tree, so their guides are listed here. */
const FOOTER_PAGES = [
  { key: 'notifications', route: NOTIFICATIONS_ROUTE, labelKey: 'navigation.notifications' },
  { key: 'exports', route: EXPORTS_ROUTE, labelKey: 'navigation.exports' },
  { key: 'settings', route: SETTINGS_ROUTE, labelKey: 'navigation.settings' },
] as const

export function footerHelpGuides(translate: (key: string) => string): HelpVisibleGuide[] {
  return FOOTER_PAGES.map(({ key, route, labelKey }) => ({
    key,
    label: translate(labelKey),
    route,
    groupLabel: null,
    groupIcon: null,
    icon: null,
    parentLabels: [],
  }))
}

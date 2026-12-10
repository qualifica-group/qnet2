import { describe, expect, it } from 'vitest'
import { HELP_GUIDE_KEYS } from '@/features/help/help-guide-keys'
import itGuide from '@/features/help/content/it/workspaces'
import enGuide from '@/features/help/content/en/workspaces'
import itGeneral from '@/features/help/content/it/general'
import enGeneral from '@/features/help/content/en/general'
import { workspaces as en } from '@/i18n/locales/en-workspaces'
import { workspaces as itLocale } from '@/i18n/locales/it-workspaces'

type I18nTree = { [key: string]: string | I18nTree }

function leafEntries(tree: I18nTree, prefix = ''): [string, string][] {
  return Object.entries(tree).flatMap(([key, value]) => {
    const path = prefix ? `${prefix}.${key}` : key
    return typeof value === 'string' ? [[path, value] as [string, string]] : leafEntries(value, path)
  })
}

describe('workspaces manual (spec 0317 AC-020)', () => {
  // REQUIREMENT CHANGED (spec 0322): the "work-order-workflows" guide makes 99; REQUIREMENT CHANGED (spec 0334): "support-topics" makes 100; REQUIREMENT CHANGED (spec 0347): "ai-assistant" makes 101; REQUIREMENT CHANGED (spec 0348): "request-imports" makes 102; REQUIREMENT CHANGED (spec 0348, chart of accounts): "chart-of-accounts" makes 103; REQUIREMENT CHANGED (spec 0359): "project-work-orders" makes 104; REQUIREMENT CHANGED (spec 0360): "treasury-movements" and "account-statements" make 106; REQUIREMENT CHANGED (spec 0362): "treasury-overview" makes 107; REQUIREMENT CHANGED (spec 0365): "agent-sales-report" makes 108; REQUIREMENT CHANGED (spec 0403): "document-checklists" makes 109; REQUIREMENT CHANGED (spec 0404 quote system statuses, merged with 0403): "quote-system-statuses" makes 110; REQUIREMENT CHANGED (spec 0410): "document-checklist-categories" makes 111; REQUIREMENT CHANGED (spec 0422 of main, merge): "formalab" makes 112; REQUIREMENT CHANGED (spec 0430): "management-control-payroll-costs" makes 113; REQUIREMENT CHANGED (spec 0433, merge with staging): "ai-assistant-settings" and "ai-assistant-costs" make 115; REQUIREMENT CHANGED (spec 0440, merge with staging): "system-settings" makes 116; REQUIREMENT CHANGED (spec 0457): "ai-assistant-restrictions" makes 118 (the count was already 117 at the base: stale 116).
  it('registers the "workspaces" guide: 118 keys in total', () => {
    expect(HELP_GUIDE_KEYS).toContain('workspaces')
    expect(HELP_GUIDE_KEYS).toHaveLength(118)
  })

  it('has the guide in IT and EN with the same section ids', () => {
    expect(itGuide.key).toBe('workspaces')
    expect(enGuide.key).toBe('workspaces')
    expect(itGuide.sections.map((section) => section.id)).toEqual(enGuide.sections.map((section) => section.id))
  })

  it('has the launcher section in the general guide, in both languages', () => {
    expect(itGeneral.sections.some((section) => section.id === 'apps-launcher')).toBe(true)
    expect(enGeneral.sections.some((section) => section.id === 'apps-launcher')).toBe(true)
  })
})

describe('workspaces i18n parity (spec 0317)', () => {
  it('has the exact same set of keys in en and it, recursively', () => {
    expect(leafEntries(itLocale).map(([path]) => path).sort()).toEqual(
      leafEntries(en).map(([path]) => path).sort(),
    )
  })

  it('has no blank value in either locale', () => {
    for (const [path, value] of [...leafEntries(en), ...leafEntries(itLocale)]) {
      expect(value.trim(), path).not.toBe('')
    }
  })
})

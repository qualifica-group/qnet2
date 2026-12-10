import { describe, expect, it } from 'vitest'
import { aiAssistantCatalog } from '@/features/ai-assistant-settings/catalog/catalog-translations'

type I18nTree = { [key: string]: string | I18nTree }

function leafEntries(tree: I18nTree, prefix = ''): [string, string][] {
  return Object.entries(tree).flatMap(([key, value]) => {
    const path = prefix ? `${prefix}.${key}` : key
    return typeof value === 'string' ? [[path, value] as [string, string]] : leafEntries(value, path)
  })
}

describe('aiAssistantCatalog i18n parity', () => {
  it('has the exact same keys in en and it, and no blank value', () => {
    const en = leafEntries(aiAssistantCatalog.en)
    const it = leafEntries(aiAssistantCatalog.it)

    expect(it.map(([path]) => path).sort()).toEqual(en.map(([path]) => path).sort())
    for (const [path, value] of [...en, ...it]) {
      expect(value.trim(), path).not.toBe('')
    }
  })
})

import { describe, expect, it } from 'vitest'
import { aiAssistantWrites as en } from '@/i18n/locales/en-ai-assistant-writes'
import { aiAssistantWrites as itLocale } from '@/i18n/locales/it-ai-assistant-writes'
import { AI_PREVIEW_REASON_CODES } from '@/features/ai-assistant/preview-group-contracts'

type I18nTree = { [key: string]: string | I18nTree }

function leafEntries(tree: I18nTree, prefix = ''): [string, string][] {
  return Object.entries(tree).flatMap(([key, value]) => {
    const path = prefix ? `${prefix}.${key}` : key
    return typeof value === 'string' ? [[path, value] as [string, string]] : leafEntries(value, path)
  })
}

describe('aiAssistantWrites i18n parity (spec 0456)', () => {
  it('has the same keys in en and it, and no blank value', () => {
    expect(leafEntries(itLocale).map(([path]) => path).sort()).toEqual(leafEntries(en).map(([path]) => path).sort())
    for (const [path, value] of [...leafEntries(en), ...leafEntries(itLocale)]) {
      expect(value.trim(), path).not.toBe('')
    }
  })

  it('has a fixed text for every known reason code, plus the generic one', () => {
    for (const locale of [en, itLocale]) {
      for (const code of [...AI_PREVIEW_REASON_CODES, 'other']) {
        expect(Object.keys(locale.reasons)).toContain(code)
      }
    }
  })
})

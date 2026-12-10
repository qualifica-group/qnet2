import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'
import { buildGuideBundle, serializeGuideBundle } from '@/features/ai-assistant/guide-bundle'

// Where the backend reads the bundle (`config('ai-assistant.guides_bundle')` default).
const BUNDLE_FILE = resolve(process.cwd(), '../backend/resources/ai-assistant/guides.json')

describe('guide bundle', () => {
  it('holds the same keys in both locales, each guide under its own key', () => {
    const { locales } = buildGuideBundle()

    expect(Object.keys(locales.it).length).toBeGreaterThan(0)
    expect(Object.keys(locales.en).sort()).toEqual(Object.keys(locales.it).sort())
    for (const [key, guide] of Object.entries(locales.it)) {
      expect(guide.key).toBe(key)
    }
    expect(locales.it.general?.title).toBeTruthy()
  })

  it('gives every guide a title and a summary in both languages, for the assistant index', () => {
    const { locales } = buildGuideBundle()
    const empty = (['it', 'en'] as const).flatMap((locale) =>
      Object.entries(locales[locale])
        .filter(([, guide]) => guide.title.trim() === '' || guide.summary.trim() === '')
        .map(([key]) => `${locale}:${key}`),
    )

    expect(empty).toEqual([])
  })

  it('is in step with the guides: run `npm run export:ai-guides` when this fails', () => {
    expect(readFileSync(BUNDLE_FILE, 'utf8').replaceAll('\r\n', '\n')).toBe(serializeGuideBundle(buildGuideBundle()))
  })
})

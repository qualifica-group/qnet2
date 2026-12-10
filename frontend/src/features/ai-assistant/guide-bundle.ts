import type { GuideBundle } from '@/features/ai-assistant/guide-contracts'
import type { HelpGuide } from '@/features/help/types'

/** Every authored guide, both locales; eager because the export reads them all at once. */
const guideModules = import.meta.glob<{ default: HelpGuide }>('../help/content/{it,en}/*.ts', { eager: true })

/** Reads the in-app guides (`features/help/content`) into the shape the backend reads (spec 0456). */
export function buildGuideBundle(): GuideBundle {
  const locales: GuideBundle['locales'] = { it: {}, en: {} }
  for (const path of Object.keys(guideModules).sort()) {
    const match = /\/content\/(it|en)\/([^/]+)\.ts$/.exec(path)
    if (match) {
      locales[match[1] as 'it' | 'en'][match[2]] = guideModules[path].default
    }
  }
  return { version: 1, locales }
}

/** The file content: stable, so the freshness test compares bytes. */
export function serializeGuideBundle(bundle: GuideBundle): string {
  return `${JSON.stringify(bundle, null, 2)}\n`
}

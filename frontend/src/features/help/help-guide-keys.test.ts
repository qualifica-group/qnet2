import { describe, expect, it } from 'vitest'
import { GENERAL_HELP_KEY, HELP_GUIDE_KEYS } from '@/features/help/help-guide-keys'

const guideFiles = import.meta.glob('./content/it/*.ts')

describe('HELP_GUIDE_KEYS', () => {
  it('has unique keys, "general" first', () => {
    expect(new Set(HELP_GUIDE_KEYS).size).toBe(HELP_GUIDE_KEYS.length)
    expect(HELP_GUIDE_KEYS[0]).toBe(GENERAL_HELP_KEY)
  })

  it('lists exactly the guides that exist: a guide file without a key (or a key without a file) fails here', () => {
    const fileKeys = Object.keys(guideFiles).map((path) => /\/([^/]+)\.ts$/.exec(path)![1])

    expect([...HELP_GUIDE_KEYS].sort()).toEqual(fileKeys.sort())
  })
})

import { readdirSync, readFileSync } from 'node:fs'
import { extname, join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

// A file saved in a Windows code page (cp1252) passes Vitest and tsc but fails `vite build`
// ("stream did not contain valid UTF-8") and shows broken accents in the page.
const ROOTS = ['src', '../backend/app', '../backend/lang', '../backend/resources', '../backend/config', '../backend/routes', '../backend/database', '../backend/tests']
const TEXT_EXTENSIONS = new Set(['.ts', '.tsx', '.css', '.php', '.json', '.txt'])

function sourceFiles(directory: string): string[] {
  return readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
    const path = join(directory, entry.name)
    if (entry.isDirectory()) return sourceFiles(path)
    return TEXT_EXTENSIONS.has(extname(entry.name)) ? [path] : []
  })
}

function isUtf8(path: string): boolean {
  try {
    new TextDecoder('utf-8', { fatal: true }).decode(readFileSync(path))
    return true
  } catch {
    return false
  }
}

describe('source files', () => {
  it('are all valid UTF-8', () => {
    const invalid = ROOTS.flatMap((root) => sourceFiles(resolve(process.cwd(), root))).filter((path) => !isUtf8(path))
    expect(invalid).toEqual([])
  })
})

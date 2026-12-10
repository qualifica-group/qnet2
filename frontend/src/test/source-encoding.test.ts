import { mkdtempSync, writeFileSync } from 'node:fs'
import { readdir, readFile } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { extname, join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

// A file saved in a Windows code page (cp1252) passes Vitest and tsc but fails `vite build`
// ("stream did not contain valid UTF-8") and shows broken accents in the page.
const ROOTS = ['scripts', 'src', '../backend/app', '../backend/lang', '../backend/resources', '../backend/config', '../backend/routes', '../backend/database', '../backend/tests']
// The files of the frontend root (config, index.html) are checked without descending into node_modules
const ROOT_FILES_DIRECTORY = '.'
const TEXT_EXTENSIONS = new Set(['.ts', '.tsx', '.js', '.mjs', '.cjs', '.html', '.css', '.php', '.json', '.txt'])
// About 14000 files: parallel reads take 1-2 s instead of 5; the cap avoids EMFILE
const PARALLEL_READS = 64
const READ_TIMEOUT_MS = 60_000

async function sourceFiles(directory: string, recursive = true): Promise<string[]> {
  const entries = await readdir(directory, { withFileTypes: true })
  const nested = await Promise.all(
    entries.map(async (entry) => {
      const path = join(directory, entry.name)
      if (entry.isDirectory()) return recursive ? sourceFiles(path) : []
      return TEXT_EXTENSIONS.has(extname(entry.name)) ? [path] : []
    }),
  )
  return nested.flat()
}

async function isUtf8(path: string): Promise<boolean> {
  try {
    new TextDecoder('utf-8', { fatal: true }).decode(await readFile(path))
    return true
  } catch {
    return false
  }
}

async function invalidUtf8(files: string[]): Promise<string[]> {
  const invalid: string[] = []
  let next = 0
  await Promise.all(
    Array.from({ length: PARALLEL_READS }, async () => {
      while (next < files.length) {
        const path = files[next++]
        if (!(await isUtf8(path))) invalid.push(path)
      }
    }),
  )
  return invalid
}

describe('source files', () => {
  it(
    'are all valid UTF-8',
    async () => {
      const cwd = process.cwd()
      const files = [...(await sourceFiles(resolve(cwd, ROOT_FILES_DIRECTORY), false)), ...(await Promise.all(ROOTS.map((root) => sourceFiles(resolve(cwd, root))))).flat()]
      expect(files.some((path) => path.endsWith('index.html'))).toBe(true)
      expect(files.some((path) => path.endsWith('export-ai-guides.mjs'))).toBe(true)
      expect(await invalidUtf8(files)).toEqual([])
    },
    READ_TIMEOUT_MS,
  )

  it('flags a file that is not UTF-8', async () => {
    const file = join(mkdtempSync(join(tmpdir(), 'encoding-')), 'bad.mjs')
    writeFileSync(file, Buffer.from([0x63, 0x61, 0x66, 0xe9]))
    expect(await invalidUtf8([file])).toEqual([file])
  })
})

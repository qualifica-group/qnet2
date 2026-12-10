// Writes the in-app guides for the backend (spec 0456): `npm run export:ai-guides`.
// The guides are TypeScript modules with extensionless imports, so Vite loads them (as the app does).
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { createServer } from 'vite'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const target = resolve(root, '../backend/resources/ai-assistant/guides.json')

const server = await createServer({ root, appType: 'custom', server: { middlewareMode: true }, logLevel: 'error' })
try {
  const { buildGuideBundle, serializeGuideBundle } = await server.ssrLoadModule('/src/features/ai-assistant/guide-bundle.ts')
  mkdirSync(dirname(target), { recursive: true })
  writeFileSync(target, serializeGuideBundle(buildGuideBundle()))
  console.log(`Guide bundle written to ${target}`)
} finally {
  await server.close()
}

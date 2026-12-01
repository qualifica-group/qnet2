import { beforeEach, describe, expect, it, vi } from 'vitest'
import { listAttachments } from '@/features/attachments/api'

const client = vi.hoisted(() => ({ get: vi.fn() }))
vi.mock('@/api/client', () => ({ apiClient: client }))

const AVATAR = 'data:image/png;base64,cG5n'

function document(id: number, uploader: { id: number; name: string } | null) {
  return { id, original_name: `file-${id}.pdf`, uploader }
}

describe('listAttachments', () => {
  beforeEach(() => client.get.mockReset())

  it('gives each document the avatar its uploader carries once in meta.uploaders', async () => {
    client.get.mockResolvedValue({
      data: {
        success: true,
        data: [document(1, { id: 9, name: 'Mario Rossi' }), document(2, { id: 9, name: 'Mario Rossi' }), document(3, null)],
        meta: { legacy_url: null, unread: 0, uploaders: [{ id: 9, name: 'Mario Rossi', avatar_url: AVATAR }] },
      },
    })

    const { documents } = await listAttachments('work-order', 2952, 'documents')

    expect(documents.map((item) => item.uploader?.avatar_url ?? null)).toEqual([AVATAR, AVATAR, null])
    expect(documents[2].uploader).toBeNull()
  })

  it('keeps the uploader without an avatar when the list carries no uploaders', async () => {
    client.get.mockResolvedValue({
      data: { success: true, data: [document(1, { id: 9, name: 'Mario Rossi' })], meta: { legacy_url: null } },
    })

    const { documents } = await listAttachments('work-order', 2952, 'documents')

    expect(documents[0].uploader).toEqual({ id: 9, name: 'Mario Rossi' })
  })
})

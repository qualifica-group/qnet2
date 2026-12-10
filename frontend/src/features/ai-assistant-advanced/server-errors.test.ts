import { describe, expect, it } from 'vitest'
import { AxiosError } from 'axios'
import { serverErrors } from '@/features/ai-assistant-advanced/server-errors'

function failure(status: number, data: unknown) {
  const error = new AxiosError('failed')
  error.response = { status, data } as AxiosError['response']
  return error
}

describe('serverErrors', () => {
  it('keeps the first text under each parameter name, and under `queue`', () => {
    const error = failure(422, { errors: { 'agent.max_turn_seconds': ['Too long.', 'Other.'], queue: ['Queue text.'] } })

    expect(serverErrors(error)).toEqual({ 'agent.max_turn_seconds': 'Too long.', queue: 'Queue text.' })
  })

  it('is empty for a failure that is not a validation answer', () => {
    expect(serverErrors(failure(500, { message: 'x' }))).toEqual({})
    expect(serverErrors(new Error('network'))).toEqual({})
  })
})

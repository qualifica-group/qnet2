import { describe, expect, it } from 'vitest'
import { AxiosError } from 'axios'
import { validationErrors } from '@/features/ai-assistant-settings/validation-errors'

function failure(status: number, data: unknown) {
  const error = new AxiosError('failed')
  error.response = { status, data } as AxiosError['response']
  return error
}

describe('validationErrors', () => {
  it('keeps the first text under each key the server used', () => {
    const error = failure(422, { errors: { 'agent.max_turn_seconds': ['Too long.', 'Other.'], queue: ['Queue text.'] } })

    expect(validationErrors(error)).toEqual({ 'agent.max_turn_seconds': 'Too long.', queue: 'Queue text.' })
  })

  it('is empty for a failure that is not a validation answer', () => {
    expect(validationErrors(failure(500, { message: 'x' }))).toEqual({})
    expect(validationErrors(new Error('network'))).toEqual({})
  })
})

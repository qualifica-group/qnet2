import { AI_ACTIONS, type AiAction } from '@/features/ai-assistant-restrictions/types'

/** The checked state of the four boxes of a role: forbidding the reading checks the other three too (spec 0457 D-4, D-5). */
export function checkedActions(explicit: AiAction[]): Record<AiAction, boolean> {
  const readForbidden = explicit.includes('read')
  return {
    read: readForbidden,
    create: readForbidden || explicit.includes('create'),
    update: readForbidden || explicit.includes('update'),
    delete: readForbidden || explicit.includes('delete'),
  }
}

/** Sets or clears one action of the explicit list; the others keep what they had, so they come back when the reading is reopened. */
export function withAction(explicit: AiAction[], action: AiAction, forbidden: boolean): AiAction[] {
  return AI_ACTIONS.filter((candidate) => (candidate === action ? forbidden : explicit.includes(candidate)))
}

export function sameActions(a: AiAction[], b: AiAction[]): boolean {
  return a.length === b.length && AI_ACTIONS.every((action) => a.includes(action) === b.includes(action))
}

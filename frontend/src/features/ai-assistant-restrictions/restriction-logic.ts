import { AI_ACTIONS, type AiAction, type UserOverrides, type UserRestrictions } from '@/features/ai-assistant-restrictions/types'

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

/** The edits left after a save: a row edited again while it was under way keeps the new edit. */
export function withoutSaved<T>(drafts: Record<number, T>, sent: Record<number, T>): Record<number, T> {
  return Object.fromEntries(Object.entries(drafts).filter(([id, draft]) => draft !== sent[Number(id)]))
}

export const NO_OVERRIDES: UserOverrides = { read: null, create: null, update: null, delete: null }

/** The person's own settings as the server holds them. */
export function overridesOf(user: UserRestrictions): UserOverrides {
  return Object.fromEntries(AI_ACTIONS.map((action) => [action, user.actions[action].override])) as UserOverrides
}

export function sameOverrides(a: UserOverrides, b: UserOverrides): boolean {
  return AI_ACTIONS.every((action) => a[action] === b[action])
}

export function hasOverrides(overrides: UserOverrides): boolean {
  return AI_ACTIONS.some((action) => overrides[action] !== null)
}

/**
 * What a person's box shows, from the role side (`inherited`) and the person's own settings: the own setting
 * wins, else the roles; a forbidden reading checks and locks the others, whose own state returns when it is reopened.
 */
export function userAction(user: UserRestrictions, overrides: UserOverrides, action: AiAction) {
  const readForbidden = overrides.read ?? user.actions.read.inherited
  const own = overrides[action] ?? user.actions[action].inherited
  return {
    checked: action === 'read' ? readForbidden : readForbidden || own,
    locked: action !== 'read' && readForbidden,
    own: overrides[action] !== null,
  }
}

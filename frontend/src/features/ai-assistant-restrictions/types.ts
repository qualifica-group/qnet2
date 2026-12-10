/** Contract of spec 0457 (`docs/specs/0457-ai-restrictions.xml`): the AI permissions of roles and people. */

export const AI_ACTIONS = ['read', 'create', 'update', 'delete'] as const

export type AiAction = (typeof AI_ACTIONS)[number]

export interface RestrictionAuthor {
  id: number
  name: string
}

export interface RoleRestrictions {
  id: number
  name: string
  /** Only what is saved: with `read` present the page shows the other three as forbidden too. */
  forbidden: AiAction[]
  updated_at: string | null
  updated_by: RestrictionAuthor | null
}

export interface ActionState {
  /** Effective, the reading that drags the others included. */
  forbidden: boolean
  /** At least one role forbids it, without the dragging. */
  inherited: boolean
  /** The person's own setting: true forbidden, false allowed, null none. */
  override: boolean | null
}

export type UserOverrides = Record<AiAction, boolean | null>

export interface UserRestrictions {
  id: number
  name: string
  roles: string[]
  actions: Record<AiAction, ActionState>
  updated_at: string | null
  updated_by: RestrictionAuthor | null
}

export interface RoleRestrictionsList {
  items: RoleRestrictions[]
}

export interface UserRestrictionsList {
  items: UserRestrictions[]
}

export interface RoleRestrictionsPayload {
  items: { id: number; forbidden: AiAction[] }[]
}

export interface UserRestrictionsPayload {
  items: { id: number; overrides: UserOverrides }[]
}

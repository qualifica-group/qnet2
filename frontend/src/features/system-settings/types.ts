/** One parent category of a list menu, as the system settings page shows it (spec 0440). */
export interface ParentCategoryMenuEntry {
  product_category_id: number
  name: string
  is_enabled: boolean
}

/** A list menu with parent category entries: its module and its i18n label. */
export interface ParentCategoryMenu {
  module: string
  label: string
  entries: ParentCategoryMenuEntry[]
}

/** What PUT sends: the entries in display order, without the names. */
export type ParentCategoryMenuEntryPayload = Pick<ParentCategoryMenuEntry, 'product_category_id' | 'is_enabled'>

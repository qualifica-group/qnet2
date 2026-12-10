/** Text and the three suggestions of the empty chat screen in one language. */
export interface EmptyScreenLocaleData {
  text: string
  suggestions: string[]
}

/** Data of the empty screen section: one screen per language of the app. */
export type EmptyScreenSectionData = Record<'it' | 'en', EmptyScreenLocaleData>

/** Operating parameters as the API lists them (spec 0456, ADR 0029): the form is drawn from these, not from names known to the page. */
export interface OperatingParameter {
  name: string
  type: 'int' | 'float'
  default: number
  min: number
  max: number
  unit: string
  group: string
  /** Value in force: the saved one, or the default. */
  value: number
}

/** name => new value; null restores the default of that name. */
export type OperatingParameterChanges = Record<string, number | null>

export interface SurfaceSwitchValues {
  floating_enabled: boolean
  page_enabled: boolean
}

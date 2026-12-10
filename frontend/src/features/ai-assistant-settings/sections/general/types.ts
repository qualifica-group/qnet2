/** Data of the general section: the switch and the spend cap per person (dollars as a string, null = no cap; the company-wide limit lives in "AI spend limits", spec 0458). */
export interface GeneralSectionData {
  enabled: boolean
  spend_cap_person_usd: string | null
}

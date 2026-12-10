/** Data of the general section: the switch and the monthly spend caps (dollars as strings, null = no cap). */
export interface GeneralSectionData {
  enabled: boolean
  spend_cap_person_usd: string | null
  spend_cap_total_usd: string | null
}

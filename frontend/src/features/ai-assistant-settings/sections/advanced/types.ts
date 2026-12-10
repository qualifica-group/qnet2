import type { OperatingParameter, SurfaceSwitchValues } from '@/features/ai-assistant-advanced/contracts'

/** Data of the advanced section: the declared parameters with the value in force, and the two surface switches. */
export interface AdvancedSectionData {
  parameters: OperatingParameter[]
  surfaces: SurfaceSwitchValues
}

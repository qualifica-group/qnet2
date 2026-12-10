import type { InstructionSectionKey } from '@/features/ai-assistant-settings/contracts'

/** Data of the instructions section: the saved text of each section and the longest text one can have. */
export interface InstructionsSectionData {
  instruction_sections: Partial<Record<InstructionSectionKey, string>>
  instructions_max_chars: number
}

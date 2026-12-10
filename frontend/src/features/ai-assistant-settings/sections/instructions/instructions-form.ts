import { z } from 'zod'
import type { TFunction } from 'i18next'
import type { InstructionsSectionData } from '@/features/ai-assistant-settings/sections/instructions/types'

export function buildInstructionsSchema(t: TFunction, maxChars: number) {
  return z.object({
    instructions: z.string().max(maxChars, t('instructions.validation.max', { max: maxChars })),
  })
}

export type InstructionsFormValues = z.infer<ReturnType<typeof buildInstructionsSchema>>

export function toInstructionsValues(data: InstructionsSectionData): InstructionsFormValues {
  return { instructions: data.instructions }
}

export function toInstructionsPayload(values: InstructionsFormValues): InstructionsFormValues {
  return values
}

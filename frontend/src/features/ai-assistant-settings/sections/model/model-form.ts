import { z } from 'zod'
import type { TFunction } from 'i18next'
import type { ModelSectionData } from '@/features/ai-assistant-settings/sections/model/types'

export function buildModelSchema(t: TFunction) {
  return z.object({ model_id: z.string().trim().min(1, t('model.validation.required')) })
}

export type ModelFormValues = z.infer<ReturnType<typeof buildModelSchema>>

export function toModelValues(data: ModelSectionData): ModelFormValues {
  return { model_id: data.model_id }
}

export function toModelPayload(values: ModelFormValues): Pick<ModelSectionData, 'model_id'> {
  return values
}

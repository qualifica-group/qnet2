import { z } from 'zod'
import type { AiService, DirectModelPrice } from '@/features/ai-assistant-settings/contracts'
import { initialPriceDraft, isPriceDraftComplete, toPricesPayload, type PriceDraft } from '@/features/ai-assistant-settings/service-keys/price-draft'
import type { AiSettingsSections } from '@/features/ai-assistant-settings/types'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'

export const AI_SERVICES = ['openrouter', 'anthropic', 'openai'] as const satisfies readonly AiService[]

const draftSchema = z.object({ input: z.string(), output: z.string(), cache_read: z.string(), cache_write: z.string() })
const flags = z.object({ openrouter: z.boolean(), anthropic: z.boolean(), openai: z.boolean() })

/** Same limit as the server's `max:120` on a model id. */
export const MODEL_ID_MAX = 120

export const serviceSchema = z
  .object({
    service: z.enum(AI_SERVICES),
    api_keys: z.object({ openrouter: z.string(), anthropic: z.string(), openai: z.string() }),
    remove: flags,
    prices: z.array(
      z.object({
        service: z.enum(['anthropic', 'openai']),
        model_id: z.string().min(1).max(MODEL_ID_MAX),
        reasoning: z.string().nullable(),
        draft: draftSchema,
      }),
    ),
  })
  // Only the rows of the active service must be complete: the others are not on screen
  .superRefine((values, context) => {
    values.prices.forEach((row, index) => {
      if (row.service === values.service && !isPriceDraftComplete(row.draft)) {
        context.addIssue({ code: 'custom', path: ['prices', index, 'draft'], message: 'incomplete' })
      }
    })
  })

export type ServiceFormValues = z.infer<typeof serviceSchema>
export type PriceRow = ServiceFormValues['prices'][number]

type ChosenSections = Partial<Pick<AiSettingsSections, 'model' | 'fallbacks'>>

/** Ids of the main model and the reserves already saved, each one a model that may need a price. */
export function chosenModelIdsOf(sections: ChosenSections | undefined): string[] {
  return [sections?.model?.model_id, ...(sections?.fallbacks?.reserves ?? [])].filter((id): id is string => Boolean(id))
}

/** `reasoning` is not edited on the page: a saved row carries its reasoning price back untouched. */
export function newPriceRow(service: PriceRow['service'], modelId: string, draft: PriceDraft, reasoning: string | null = null): PriceRow {
  return { service, model_id: modelId, reasoning, draft }
}

/** Keys always start empty: the saved key never reaches the browser. */
export function toServiceValues(data: ServiceSectionData): ServiceFormValues {
  return {
    service: data.service,
    api_keys: { openrouter: '', anthropic: '', openai: '' },
    remove: { openrouter: false, anthropic: false, openai: false },
    prices: data.direct_prices.map((row) =>
      newPriceRow(row.service, row.model_id, initialPriceDraft(row.prices, null), row.prices.reasoning),
    ),
  }
}

/**
 * Only what the person changed travels, so a form opened before another save does not send old values back:
 * the service when it was changed, the prices (the whole set, the server replaces it) when they were touched,
 * the keys typed (an empty field keeps the saved key, the server's rule too) unless marked for removal.
 * An unfinished row of a service that is not active is not a saved price and is left out.
 */
export function toServicePayload(values: ServiceFormValues, dirty: Partial<Record<keyof ServiceFormValues, unknown>>) {
  return {
    ...(dirty.service ? { service: values.service } : {}),
    api_keys: Object.fromEntries(Object.entries(values.api_keys).filter(([name, key]) => key.trim() !== '' && !values.remove[name as AiService])),
    remove_api_keys: AI_SERVICES.filter((service) => values.remove[service]),
    ...(dirty.prices
      ? {
          direct_prices: values.prices
            .filter((row) => isPriceDraftComplete(row.draft))
            .map((row): DirectModelPrice => ({ service: row.service, model_id: row.model_id, prices: toPricesPayload(row.draft, row.reasoning) })),
        }
      : {}),
  }
}

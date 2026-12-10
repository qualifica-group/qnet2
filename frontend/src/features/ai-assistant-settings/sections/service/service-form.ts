import { z } from 'zod'
import type { AiService, DirectModelPrice } from '@/features/ai-assistant-settings/contracts'
import { initialPriceDraft, isPriceDraftComplete, toPricesPayload, type PriceDraft } from '@/features/ai-assistant-settings/service-keys/price-draft'
import type { AiSettingsSections } from '@/features/ai-assistant-settings/types'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'

export const AI_SERVICES = ['openrouter', 'anthropic', 'openai'] as const satisfies readonly AiService[]

const draftSchema = z.object({ input: z.string(), output: z.string(), cache_read: z.string(), cache_write: z.string() })
const flags = z.object({ openrouter: z.boolean(), anthropic: z.boolean(), openai: z.boolean() })

export const serviceSchema = z.object({
  service: z.enum(AI_SERVICES),
  api_keys: z.object({ openrouter: z.string(), anthropic: z.string(), openai: z.string() }),
  remove: flags,
  prices: z.array(
    z.object({
      service: z.enum(['anthropic', 'openai']),
      model_id: z.string().min(1),
      reasoning: z.string().nullable(),
      draft: draftSchema.refine(isPriceDraftComplete),
    }),
  ),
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

/** Only the keys typed travel; an empty field keeps the saved key (the server's rule too). */
export function toServicePayload(values: ServiceFormValues) {
  return {
    service: values.service,
    api_keys: Object.fromEntries(Object.entries(values.api_keys).filter(([, key]) => key.trim() !== '')),
    remove_api_keys: AI_SERVICES.filter((service) => values.remove[service]),
    direct_prices: values.prices.map(
      (row): DirectModelPrice => ({ service: row.service, model_id: row.model_id, prices: toPricesPayload(row.draft, row.reasoning) }),
    ),
  }
}

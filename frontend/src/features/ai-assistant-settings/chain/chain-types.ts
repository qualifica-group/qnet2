/** Mirrors `AiFallbackModel::CHAIN_MAX` of the backend: the server is the one that refuses more. */
export const MAX_CHAIN_POSITIONS = 5

/** One position of the chain of models; position 1 (index 0) is the main model. Null level and no provider are the defaults. */
export interface ChainPosition {
  model_id: string
  reasoning_effort: string | null
  /** In the order they are tried; empty is "the fastest at the moment". */
  preferred_providers: string[]
}

/** Data of the `chain` section (`ChainSectionResource`). */
export interface ChainSectionData {
  positions: ChainPosition[]
}

export type ChainField = 'model_id' | 'reasoning_effort' | 'preferred_providers'

/** The refusals of one position; `providers` are those of single providers, by their place in the list. */
export type ChainPositionErrors = Partial<Record<ChainField, string>> & { providers?: Record<number, string> }

/** Server refusals by 0-based index of the position, as in the keys `positions.<index>.<field>` of the 422. */
export type ChainErrors = Record<number, ChainPositionErrors>

/** The criteria that filter the providers of a model (routing section). */
export interface ChainRouting {
  zdr: boolean
  dataCollection: string
  requireParameters: boolean
}

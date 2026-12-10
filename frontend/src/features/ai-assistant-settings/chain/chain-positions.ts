import { MAX_CHAIN_POSITIONS, type ChainPosition } from '@/features/ai-assistant-settings/chain/chain-types'

/** The positions in the order of `orderedIds`; a model keeps its own level and provider wherever it goes. */
export function reorderPositions(positions: ChainPosition[], orderedIds: string[]): ChainPosition[] {
  const byId = new Map(positions.map((position) => [position.model_id, position]))
  return orderedIds.flatMap((id) => byId.get(id) ?? [])
}

/** Removes a position unless it is the last one: the chain always has a main model. */
export function removePosition(positions: ChainPosition[], index: number): ChainPosition[] {
  return positions.length <= 1 ? positions : positions.filter((_, current) => current !== index)
}

export type AddRefusal = 'present' | 'full'

/** Appends a model with the default level and provider, unless it is already in the chain or the chain is full. */
export function addPosition(
  positions: ChainPosition[],
  modelId: string,
  max: number = MAX_CHAIN_POSITIONS,
): { positions: ChainPosition[]; refused: AddRefusal | null } {
  if (positions.some((position) => position.model_id === modelId)) return { positions, refused: 'present' }
  if (positions.length >= max) return { positions, refused: 'full' }
  return { positions: [...positions, { model_id: modelId, reasoning_effort: null, preferred_provider: null }], refused: null }
}

export function withPositionChange(
  positions: ChainPosition[],
  index: number,
  change: Partial<Pick<ChainPosition, 'reasoning_effort' | 'preferred_provider'>>,
): ChainPosition[] {
  return positions.map((position, current) => (current === index ? { ...position, ...change } : position))
}

export type RoutingSort = 'throughput' | 'price' | 'latency'
export type DataCollection = 'deny' | 'allow'

/** Data of the routing section: how OpenRouter picks the provider of each request. */
export interface RoutingSectionData {
  zdr: boolean
  data_collection: DataCollection
  require_parameters: boolean
  sort: RoutingSort
}

import { CATALOG_VIEWS } from '@/features/ai-assistant-settings/catalog/catalog-views'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'

/** The catalog view of the active service: the single point the "Modello" section mounts. Another service starts from scratch (search, order, family). */
export function ServiceCatalogView(props: CatalogViewProps) {
  const View = CATALOG_VIEWS[props.service]

  return <View key={props.service} {...props} />
}

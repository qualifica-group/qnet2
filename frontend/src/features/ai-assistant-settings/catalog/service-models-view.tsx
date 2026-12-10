import { useMemo, useState } from 'react'
import { ArrowLeft } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { useServiceCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { MODEL_ORDERS, USAGE_ORDERS, sortModels, type ModelOrder } from '@/features/ai-assistant-settings/catalog/catalog-order'
import { filterModels, modelsOfFamily } from '@/features/ai-assistant-settings/catalog/catalog-search'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'
import { FamiliesGrid } from '@/features/ai-assistant-settings/catalog/families-grid'
import { ModelsGrid } from '@/features/ai-assistant-settings/catalog/models-grid'
import { UsageSourceNote } from '@/features/ai-assistant-settings/usage-source-note'

const SORT_SELECT_ID = 'ai-catalog-sort'

/**
 * The view of one service (spec 0456): the families grid, one click to the models of a family, a search over
 * every family. A service with a single family (OpenAI) opens on its models. The whole list is already in the
 * browser, so searching and opening a family never call the server. Usage figures exist only for OpenRouter.
 */
export function ServiceModelsView({ service, selectedModelId, onSelectModel }: CatalogViewProps) {
  const { t } = useTranslation('aiAssistantCatalog')
  const { data, isLoading, isError } = useServiceCatalog(service)
  const [chosenFamily, setFamily] = useState<string | null>(null)
  const [search, setSearch] = useState('')
  const [order, setOrder] = useState<ModelOrder>('recent')
  const orders = MODEL_ORDERS.filter((key) => service === 'openrouter' || !USAGE_ORDERS.includes(key))
  const searching = search.trim() !== ''
  const models = useMemo(() => data?.models ?? [], [data])
  const onlyFamily = data?.families.length === 1 ? data.families[0].name : null
  const family = chosenFamily ?? onlyFamily
  const shown = useMemo(
    () => sortModels(searching ? filterModels(models, search) : family === null ? [] : modelsOfFamily(models, family), order),
    [family, models, order, search, searching],
  )

  if (isLoading) {
    return <Skeleton aria-busy="true" aria-label={t('loading')} className="h-48 w-full" />
  }

  if (isError || !data) {
    return <p className="text-sm text-destructive" role="alert">{t('loadError')}</p>
  }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center gap-2">
        {chosenFamily !== null && !searching ? (
          <Button onClick={() => setFamily(null)} size="sm" type="button" variant="secondary">
            <ArrowLeft aria-hidden="true" className="size-3.5" />
            {t('models.back')}
          </Button>
        ) : null}
        <Input
          aria-label={t('search')}
          className="max-w-xs"
          onChange={(event) => setSearch(event.target.value)}
          placeholder={t('searchPlaceholder')}
          type="search"
          value={search}
        />
        <Label className="flex items-center gap-2 text-sm" htmlFor={SORT_SELECT_ID}>
          {t('sortBy')}
          <Select onValueChange={(value) => setOrder(value as ModelOrder)} value={order}>
            <SelectTrigger id={SORT_SELECT_ID} size="sm">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {orders.map((key) => (
                <SelectItem key={key} value={key}>{t(`orders.${key}`)}</SelectItem>
              ))}
            </SelectContent>
          </Select>
        </Label>
      </div>

      {searching || family !== null ? (
        <>
          <ModelsGrid
            key={order}
            label={searching ? t('searchResults') : onlyFamily === null ? t('models.titleOfFamily', { family }) : t('models.title')}
            models={shown}
            onSelectModel={onSelectModel}
            selectedModelId={selectedModelId}
            showFamily={searching && onlyFamily === null}
            showUsage={service === 'openrouter'}
          />
          {service === 'openrouter' ? <UsageSourceNote stats={data} /> : null}
        </>
      ) : (
        <>
          <p className="text-xs text-muted-foreground">{t('families.openHint')}</p>
          <FamiliesGrid families={data.families} onOpenFamily={setFamily} />
        </>
      )}
    </div>
  )
}

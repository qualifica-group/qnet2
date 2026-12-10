import { useId, useMemo, useState } from 'react'
import { ArrowLeft } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { useServiceCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { isUnpriced } from '@/features/ai-assistant-settings/catalog/catalog-format'
import { MODEL_ORDERS, USAGE_ORDERS, sortModels, type ModelOrder } from '@/features/ai-assistant-settings/catalog/catalog-order'
import { filterModels, modelsOfFamily } from '@/features/ai-assistant-settings/catalog/catalog-search'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'
import { FamiliesGrid } from '@/features/ai-assistant-settings/catalog/families-grid'
import { ModelsGrid } from '@/features/ai-assistant-settings/catalog/models-grid'
import { UsageSourceNote } from '@/features/ai-assistant-settings/usage-source-note'

/**
 * The view of one service (spec 0456): for OpenRouter the families grid, one click to the models of a family, a
 * search over every family. The other services (decision 12: Anthropic has one grid) and a single family open on one
 * grid with every model. The whole list is already in the
 * browser, so searching and opening a family never call the server. Usage figures exist only for OpenRouter.
 */
export function ServiceModelsView({ service, selectedModelId, onSelectModel }: CatalogViewProps) {
  const { t } = useTranslation('aiAssistantCatalog')
  const sortSelectId = useId()
  const { data, isLoading, isError } = useServiceCatalog(service)
  const [chosenFamily, setFamily] = useState<string | null>(null)
  const [search, setSearch] = useState('')
  const [order, setOrder] = useState<ModelOrder>('recent')
  const orders = MODEL_ORDERS.filter((key) => service === 'openrouter' || !USAGE_ORDERS.includes(key))
  const searching = search.trim() !== ''
  const models = useMemo(() => data?.models ?? [], [data])
  const flat = service !== 'openrouter' || data?.families.length === 1
  // Direct services have one grid whose family column carries the line (Opus, Haiku): it stays even with one family.
  const familyColumn = service !== 'openrouter' || (data?.families.length ?? 0) > 1
  const selected = selectedModelId === null ? null : (models.find((model) => model.id === selectedModelId)?.name ?? selectedModelId)
  const shown = useMemo(() => {
    if (searching) return sortModels(filterModels(models, search), order)
    if (flat) return sortModels(models, order)
    return sortModels(chosenFamily === null ? [] : modelsOfFamily(models, chosenFamily), order)
  }, [chosenFamily, flat, models, order, search, searching])

  const unpriced = service === 'openrouter' ? [] : shown.filter(isUnpriced)
  // A direct service bills by the OpenRouter price: a model without one would leave the caps depending on an unknown cost
  const selectModel = (model: ModelDescriptor) => {
    if (!isUnpriced(model) || service === 'openrouter') onSelectModel(model)
  }

  if (isLoading) {
    return <Skeleton aria-busy="true" aria-label={t('loading')} className="h-48 w-full" />
  }

  if (isError || !data) {
    return <p className="text-sm text-destructive" role="alert">{t('loadError')}</p>
  }

  return (
    <div className="space-y-3">
      {selected === null ? null : <p className="text-sm font-medium">{t('models.selected', { name: selected })}</p>}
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
        <Label className="flex items-center gap-2 text-sm" htmlFor={sortSelectId}>
          {t('sortBy')}
          <Select onValueChange={(value) => setOrder(value as ModelOrder)} value={order}>
            <SelectTrigger id={sortSelectId} size="sm">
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

      {searching || flat || chosenFamily !== null ? (
        <>
          <ModelsGrid
            key={order}
            label={searching ? t('searchResults') : flat ? t('models.title') : t('models.titleOfFamily', { family: chosenFamily })}
            models={shown}
            onSelectModel={selectModel}
            selectedModelId={selectedModelId}
            requirePrice={service !== 'openrouter'}
            showFamily={(searching || flat) && familyColumn}
            showUsage={service === 'openrouter'}
          />
          {service === 'openrouter' ? <UsageSourceNote stats={data} /> : null}
          {unpriced.length === 0 ? null : <p className="text-xs text-muted-foreground">{t('models.unpriced', { names: unpriced.map((model) => model.name).join(', ') })}</p>}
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

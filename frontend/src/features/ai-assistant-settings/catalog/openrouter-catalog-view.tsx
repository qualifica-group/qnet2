import { useMemo, useState } from 'react'
import { ArrowLeft } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'
import { useOpenRouterCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { filterModels, modelsOfFamily } from '@/features/ai-assistant-settings/catalog/catalog-search'
import type { CatalogViewProps } from '@/features/ai-assistant-settings/catalog/catalog-view-props'
import { FamiliesGrid } from '@/features/ai-assistant-settings/catalog/families-grid'
import { ModelsGrid } from '@/features/ai-assistant-settings/catalog/models-grid'
import { UsageSourceNote } from '@/features/ai-assistant-settings/usage-source-note'

/**
 * The OpenRouter view (spec 0456): the families grid, one click to the models of a family, a search over
 * every family. The whole list is already in the browser, so searching and opening a family never call the server.
 */
export function OpenRouterCatalogView({ selectedModelId, onSelectModel }: CatalogViewProps) {
  const { t } = useTranslation('aiAssistantCatalog')
  const { data, isLoading, isError } = useOpenRouterCatalog()
  const [family, setFamily] = useState<string | null>(null)
  const [search, setSearch] = useState('')
  const searching = search.trim() !== ''
  const models = useMemo(() => data?.models ?? [], [data])
  const shown = useMemo(
    () => (searching ? filterModels(models, search) : family === null ? [] : modelsOfFamily(models, family)),
    [family, models, search, searching],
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
        {family !== null && !searching ? (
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
      </div>

      {searching || family !== null ? (
        <>
          <ModelsGrid
            label={searching ? t('searchResults') : t('models.titleOfFamily', { family })}
            models={shown}
            onSelectModel={onSelectModel}
            selectedModelId={selectedModelId}
            showFamily={searching}
          />
          <UsageSourceNote stats={data} />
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

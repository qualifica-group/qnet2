import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { TREE_MAX_LEVELS, type TreeDimension } from '@/features/tree/tree-api'
import type { TreeMetric, TreeModule } from '@/features/tree/tree-config'
import { selectableTreeDimensions, setTreeLevel, treeLevelColorClass } from '@/features/tree/tree-settings'

/** Select value standing for "no level here". */
const NO_LEVEL = '__none__'
const LEVEL_INDEXES = Array.from({ length: TREE_MAX_LEVELS }, (_, index) => index)
const PRESET_SEPARATOR = ' › '

interface TreeLevelsProps {
  module: TreeModule
  levels: TreeDimension[]
  onLevelsChange: (levels: TreeDimension[]) => void
  sortField: string
  onSortFieldChange: (field: string) => void
  /** The columns the actor may see: the "Ordina per" choices. */
  metrics: readonly TreeMetric[]
}

/**
 * The grouping controls of the "Albero" (specs 0445 D-2/D-13, 0447): the presets, the
 * five level pickers (a level is available once the previous one is set, and
 * offers only the dimensions not already above it) and "Ordina per".
 */
export function TreeLevels({ module, levels, onLevelsChange, sortField, onSortFieldChange, metrics }: TreeLevelsProps) {
  const { t } = useTranslation()
  const dimensionLabel = (dimension: TreeDimension) => t(`tree.dimensions.${dimension}`)

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center gap-1.5">
        <span className="text-xs font-medium text-muted-foreground uppercase">{t('tree.presetsLabel')}</span>
        {module.presets.map((preset) => (
          <Button key={preset.join('-')} type="button" variant="outline" size="xs" onClick={() => onLevelsChange([...preset])}>
            {preset.map(dimensionLabel).join(PRESET_SEPARATOR)}
          </Button>
        ))}
      </div>

      <div className="grid grid-cols-2 gap-3 rounded-xl border border-border bg-surface p-3 sm:grid-cols-3 lg:grid-cols-6">
        {LEVEL_INDEXES.map((index) => (
          <div key={index} className="flex min-w-0 flex-col gap-1">
            <Label htmlFor={`tree-level-${index}`} className="flex items-center gap-1.5 text-xs text-muted-foreground">
              <span aria-hidden className={cn('size-2 rounded-full', treeLevelColorClass(index))} />
              {t('tree.levelLabel', { number: index + 1 })}
            </Label>
            <Select
              value={levels[index] ?? NO_LEVEL}
              disabled={index > levels.length}
              onValueChange={(value) =>
                onLevelsChange(setTreeLevel(levels, index, value === NO_LEVEL ? null : (value as TreeDimension)))
              }
            >
              <SelectTrigger id={`tree-level-${index}`} size="sm" className="w-full">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {index > 0 ? <SelectItem value={NO_LEVEL}>{t('tree.noLevel')}</SelectItem> : null}
                {selectableTreeDimensions(module.dimensions, levels, index).map((dimension) => (
                  <SelectItem key={dimension} value={dimension}>
                    {dimensionLabel(dimension)}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
        ))}

        <div className="flex min-w-0 flex-col gap-1">
          <Label htmlFor="tree-sort" className="text-xs text-muted-foreground">
            {t('tree.sortLabel')}
          </Label>
          <Select value={sortField} onValueChange={onSortFieldChange}>
            <SelectTrigger id="tree-sort" size="sm" className="w-full">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {metrics.map((metric) => (
                <SelectItem key={metric.id} value={metric.id}>
                  {t(`tree.columns.${metric.id}`)}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
      </div>
    </div>
  )
}

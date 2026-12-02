import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import {
  WORK_ORDER_TREE_MAX_LEVELS,
  type WorkOrderTreeDimension,
} from '@/features/work-orders/tree/work-order-tree-api'
import {
  WORK_ORDER_TREE_AMOUNT_FIELDS,
  WORK_ORDER_TREE_PRESETS,
  WORK_ORDER_TREE_SORT_FIELDS,
  selectableTreeDimensions,
  setTreeLevel,
  treeLevelColorClass,
  type WorkOrderTreeSortField,
} from '@/features/work-orders/tree/work-order-tree-settings'

/** Select value standing for "no level here". */
const NO_LEVEL = '__none__'
const LEVEL_INDEXES = Array.from({ length: WORK_ORDER_TREE_MAX_LEVELS }, (_, index) => index)
const PRESET_SEPARATOR = ' › '

interface WorkOrderTreeLevelsProps {
  levels: WorkOrderTreeDimension[]
  onLevelsChange: (levels: WorkOrderTreeDimension[]) => void
  sortField: WorkOrderTreeSortField
  onSortFieldChange: (field: WorkOrderTreeSortField) => void
  amountsVisible: boolean
}

/**
 * The grouping controls of the Albero (spec 0445, D-2/D-13): the presets, the
 * five level pickers (a level is available once the previous one is set, and
 * offers only the dimensions not already above it) and "Ordina per".
 */
export function WorkOrderTreeLevels({ levels, onLevelsChange, sortField, onSortFieldChange, amountsVisible }: WorkOrderTreeLevelsProps) {
  const { t } = useTranslation()
  const dimensionLabel = (dimension: WorkOrderTreeDimension) => t(`workOrders.tree.dimensions.${dimension}`)
  const sortFields = WORK_ORDER_TREE_SORT_FIELDS.filter((field) => amountsVisible || !WORK_ORDER_TREE_AMOUNT_FIELDS.has(field))

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center gap-1.5">
        <span className="text-xs font-medium text-muted-foreground uppercase">{t('workOrders.tree.presetsLabel')}</span>
        {WORK_ORDER_TREE_PRESETS.map((preset) => (
          <Button key={preset.join('-')} type="button" variant="outline" size="xs" onClick={() => onLevelsChange([...preset])}>
            {preset.map(dimensionLabel).join(PRESET_SEPARATOR)}
          </Button>
        ))}
      </div>

      <div className="grid grid-cols-2 gap-3 rounded-xl border border-border bg-surface p-3 sm:grid-cols-3 lg:grid-cols-6">
        {LEVEL_INDEXES.map((index) => (
          <div key={index} className="flex min-w-0 flex-col gap-1">
            <Label htmlFor={`work-order-tree-level-${index}`} className="flex items-center gap-1.5 text-xs text-muted-foreground">
              <span aria-hidden className={cn('size-2 rounded-full', treeLevelColorClass(index))} />
              {t('workOrders.tree.levelLabel', { number: index + 1 })}
            </Label>
            <Select
              value={levels[index] ?? NO_LEVEL}
              disabled={index > levels.length}
              onValueChange={(value) =>
                onLevelsChange(setTreeLevel(levels, index, value === NO_LEVEL ? null : (value as WorkOrderTreeDimension)))
              }
            >
              <SelectTrigger id={`work-order-tree-level-${index}`} size="sm" className="w-full">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {index > 0 ? <SelectItem value={NO_LEVEL}>{t('workOrders.tree.noLevel')}</SelectItem> : null}
                {selectableTreeDimensions(levels, index).map((dimension) => (
                  <SelectItem key={dimension} value={dimension}>
                    {dimensionLabel(dimension)}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
        ))}

        <div className="flex min-w-0 flex-col gap-1">
          <Label htmlFor="work-order-tree-sort" className="text-xs text-muted-foreground">
            {t('workOrders.tree.sortLabel')}
          </Label>
          <Select value={sortField} onValueChange={(value) => onSortFieldChange(value as WorkOrderTreeSortField)}>
            <SelectTrigger id="work-order-tree-sort" size="sm" className="w-full">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {sortFields.map((field) => (
                <SelectItem key={field} value={field}>
                  {t(`workOrders.tree.columns.${field}`)}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
      </div>
    </div>
  )
}

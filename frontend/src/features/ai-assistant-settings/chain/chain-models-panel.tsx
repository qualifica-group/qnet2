import { useMemo } from 'react'
import { Plus, X } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { SortableList } from '@/components/ui/sortable-list'
import { ChainLevelSelect, ChainProviderControl } from '@/features/ai-assistant-settings/chain/chain-position-controls'
import { removePosition, reorderPositions, withPositionChange } from '@/features/ai-assistant-settings/chain/chain-positions'
import {
  MAX_CHAIN_POSITIONS,
  type ChainErrors,
  type ChainPosition,
  type ChainRouting,
} from '@/features/ai-assistant-settings/chain/chain-types'
import type { AiService, ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

interface ChainModelsPanelProps {
  /** The chain in order; position 1 is the main model. */
  positions: ChainPosition[]
  /** The descriptors the rows are drawn from, by model id. */
  models: Record<string, ModelDescriptor>
  service: AiService
  routing: ChainRouting
  max?: number
  errors?: ChainErrors
  /** Refusal about the whole list (count, turn duration). */
  generalError?: string | null
  /** A refused pick (model already present, chain full), shown under the add button. */
  pickNotice?: string | null
  disabled?: boolean
  onChange: (positions: ChainPosition[]) => void
  /** The page opens the families → models view and adds the pick with `addPosition`. */
  onAdd: () => void
}

/** The chain of models: ordered, draggable, with level and provider per position. Pure UI: no save, no catalog fetch. */
export function ChainModelsPanel({
  positions,
  models,
  service,
  routing,
  max = MAX_CHAIN_POSITIONS,
  errors,
  generalError,
  pickNotice,
  disabled = false,
  onChange,
  onAdd,
}: ChainModelsPanelProps) {
  const { t } = useTranslation('aiAssistantSettings', { keyPrefix: 'chain.panel' })
  const items = useMemo(() => positions.map((position) => ({ id: position.model_id })), [positions])
  const full = positions.length >= max

  const renderRow = ({ id }: { id: string }) => {
    const index = positions.findIndex((position) => position.model_id === id)
    const position = positions[index]
    const model = models[id]
    const name = model ? `${model.family} ${model.name}` : id
    const { providers: providerErrors, ...fieldErrors } = errors?.[index] ?? {}
    const rowErrors = Object.values(fieldErrors)

    return (
      <div className="flex flex-col gap-1">
        <div className="flex flex-wrap items-center gap-2">
          <span className="w-20 shrink-0 text-xs text-muted-foreground">
            {index === 0 ? t('main') : t('reserve', { position: index })}
          </span>
          <span className="min-w-48 flex-1 truncate text-sm">
            {name}
            {model ? null : <span className="ml-2 text-xs text-muted-foreground">({t('unknown')})</span>}
          </span>
          {model ? (
            <ChainLevelSelect
              model={model}
              name={name}
              value={position.reasoning_effort}
              disabled={disabled}
              onChange={(level) => onChange(withPositionChange(positions, index, { reasoning_effort: level }))}
            />
          ) : null}
          {service === 'openrouter' ? (
            <ChainProviderControl
              modelId={id}
              name={name}
              level={position.reasoning_effort}
              value={position.preferred_providers}
              routing={routing}
              errors={providerErrors}
              disabled={disabled}
              onChange={(tags) => onChange(withPositionChange(positions, index, { preferred_providers: tags }))}
            />
          ) : null}
          <Button
            type="button"
            variant="secondary"
            size="icon-xs"
            disabled={disabled || positions.length <= 1}
            aria-label={t('remove', { name })}
            onClick={() => onChange(removePosition(positions, index))}
          >
            <X />
          </Button>
        </div>
        {rowErrors.map((message) => (
          <p key={message} role="alert" className="text-xs text-destructive">
            {message}
          </p>
        ))}
      </div>
    )
  }

  return (
    <section className="flex flex-col gap-2">
      <div className="flex items-center justify-between gap-2">
        <h3 className="text-base font-semibold">{t('title')}</h3>
        <span className="text-xs text-muted-foreground">{t('count', { count: positions.length, max })}</span>
      </div>
      <p className="text-xs text-muted-foreground">{t('hint')}</p>

      <SortableList
        items={items}
        renderItem={renderRow}
        onReorder={(orderedIds) => onChange(reorderPositions(positions, orderedIds))}
        dragHandleLabel={t('dragHandle')}
        disabled={disabled}
        // A row grows when its providers open: handle and remove button stay level with its first line
        itemClassName={() => 'items-start'}
        handleClassName="mt-[7px]"
      />

      {generalError ? (
        <p role="alert" className="text-xs text-destructive">
          {generalError}
        </p>
      ) : null}

      <div className="flex items-center gap-2">
        <Button type="button" variant="secondary" size="sm" disabled={disabled || full} onClick={onAdd}>
          <Plus />
          {t('add')}
        </Button>
        {full ? <span className="text-xs text-muted-foreground">{t('full', { max })}</span> : null}
        {pickNotice ? (
          <span role="alert" className="text-xs text-destructive">
            {pickNotice}
          </span>
        ) : null}
      </div>
    </section>
  )
}

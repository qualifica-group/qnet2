import { ArrowDown, ArrowUp, Plus, X } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

/** Mirrors `AiFallbackModel::MAX` of the backend: the server is the one that refuses more. */
const MAX_FALLBACKS = 4

interface FallbackListProps {
  /** The reserves in order, first reserve first. */
  reserves: ModelDescriptor[]
  max?: number
  /** Server refusals by 1-based position. */
  errors?: Record<number, string>
  disabled?: boolean
  onChange: (modelIds: string[]) => void
  /** The page opens the model view (ticket 06) and adds the pick to `reserves`. */
  onAdd: () => void
}

function moved(ids: string[], from: number, to: number): string[] {
  const next = [...ids]
  next.splice(to, 0, ...next.splice(from, 1))
  return next
}

/** Ordered list of fallback models: reorder, remove, and ask the page to add one. Pure UI: no fetch. */
export function FallbackList({ reserves, max = MAX_FALLBACKS, errors, disabled = false, onChange, onAdd }: FallbackListProps) {
  const { t } = useTranslation('aiAssistantFallbacks')
  const ids = reserves.map((model) => model.id)
  const full = reserves.length >= max

  return (
    <section className="flex flex-col gap-2">
      <div className="flex items-center justify-between gap-2">
        <h3 className="text-base font-semibold">{t('title')}</h3>
        <span className="text-xs text-muted-foreground">{t('count', { count: reserves.length, max })}</span>
      </div>
      <p className="text-xs text-muted-foreground">{t('hint')}</p>

      {reserves.length === 0 ? (
        <p className="text-sm text-muted-foreground">{t('empty')}</p>
      ) : (
        <ol className="flex flex-col gap-2">
          {reserves.map((model, index) => (
            <li key={model.id} className="rounded-lg border bg-card p-2">
              <div className="flex items-center gap-2">
                <span className="w-24 shrink-0 text-xs text-muted-foreground">{t('position', { position: index + 1 })}</span>
                <span className="min-w-0 flex-1 truncate text-sm">
                  {model.family} {model.name}
                  {model.supports_tools === null ? <span className="ml-2 text-xs text-muted-foreground">({t('unknown')})</span> : null}
                </span>
                <Button
                  type="button"
                  variant="secondary"
                  size="icon-xs"
                  disabled={disabled || index === 0}
                  aria-label={t('moveUp', { name: model.name })}
                  onClick={() => onChange(moved(ids, index, index - 1))}
                >
                  <ArrowUp />
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  size="icon-xs"
                  disabled={disabled || index === reserves.length - 1}
                  aria-label={t('moveDown', { name: model.name })}
                  onClick={() => onChange(moved(ids, index, index + 1))}
                >
                  <ArrowDown />
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  size="icon-xs"
                  disabled={disabled}
                  aria-label={t('remove', { name: model.name })}
                  onClick={() => onChange(ids.filter((id) => id !== model.id))}
                >
                  <X />
                </Button>
              </div>
              {errors?.[index + 1] ? (
                <p role="alert" className="mt-1 text-xs text-destructive">
                  {errors[index + 1]}
                </p>
              ) : null}
            </li>
          ))}
        </ol>
      )}

      <div className="flex items-center gap-2">
        <Button type="button" variant="secondary" size="sm" disabled={disabled || full} onClick={onAdd}>
          <Plus />
          {t('add')}
        </Button>
        {full ? <span className="text-xs text-muted-foreground">{t('full', { max })}</span> : null}
      </div>
    </section>
  )
}

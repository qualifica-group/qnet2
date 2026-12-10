import type { ICellRendererParams } from 'ag-grid-community'
import { Checkbox } from '@/components/ui/checkbox'
import type { ModelProvider } from '@/features/ai-assistant-settings/contracts'

export interface ProviderRow extends ModelProvider {
  chosen: boolean
}

interface ProviderChoiceCellParams extends ICellRendererParams<ProviderRow> {
  disabled: boolean
  label: (name: string) => string
  onToggle: (tag: string, chosen: boolean) => void
}

/** The box of a provider: its state is the tick, the name for assistive technology is the provider's. */
export function ProviderChoiceCell({ data, disabled, label, onToggle }: ProviderChoiceCellParams) {
  if (!data) return null
  return (
    <span className="flex h-full items-center justify-center">
      <Checkbox
        aria-label={label(data.name)}
        checked={data.chosen}
        disabled={disabled}
        onCheckedChange={(next) => onToggle(data.tag, next === true)}
      />
    </span>
  )
}

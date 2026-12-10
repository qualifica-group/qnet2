import type { ReactNode } from 'react'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'

interface StatusFlagSwitchProps {
  id: string
  label: string
  checked: boolean
  disabled: boolean
  onCheckedChange: (checked: boolean) => void
  /** Trailing content of the line, e.g. the badge the flag shows. */
  children?: ReactNode
}

/** One on/off flag of a working status row in the configurator (`requires_note`, `creates_contract`). */
export function StatusFlagSwitch({ id, label, checked, disabled, onCheckedChange, children }: StatusFlagSwitchProps) {
  return (
    <div className="flex items-center gap-2">
      <Switch id={id} checked={checked} disabled={disabled} onCheckedChange={onCheckedChange} />
      <Label htmlFor={id} className="text-xs font-normal text-muted-foreground">
        {label}
      </Label>
      {children}
    </div>
  )
}

import { AudioLines, FileText, Image, Type, type LucideIcon } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { ModelInput } from '@/features/ai-assistant-settings/contracts'

const INPUT_ICONS: Record<ModelInput, LucideIcon> = {
  text: Type,
  document: FileText,
  image: Image,
  audio: AudioLines,
}

/** The input types of a model as icons; each carries its name as text for screen readers and as a tooltip. */
export function ModelInputIcons({ inputs }: { inputs: ModelInput[] }) {
  const { t } = useTranslation('aiAssistantCatalog')

  return (
    <ul className="flex h-full items-center gap-1.5">
      {inputs.map((input) => {
        const Icon = INPUT_ICONS[input]
        const label = t(`inputs.${input}`)

        return (
          <li key={input} title={label}>
            <Icon aria-hidden="true" className="size-3.5" />
            <span className="sr-only">{label}</span>
          </li>
        )
      })}
    </ul>
  )
}

import { AudioLines, FileText, Image, Type, type LucideIcon } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip'
import type { ModelInput, ModelOutput } from '@/features/ai-assistant-settings/contracts'

const MODALITY_ICONS: Record<ModelInput | ModelOutput, LucideIcon> = {
  text: Type,
  document: FileText,
  image: Image,
  audio: AudioLines,
}

interface ModelModalityIconsProps {
  /** Which list of the model this is: it picks the translation group ("inputs" or "outputs"). */
  group: 'inputs' | 'outputs'
  modalities: (ModelInput | ModelOutput)[]
}

/** The input or output types of a model as icons; each carries its name as text for screen readers and as a tooltip. */
export function ModelModalityIcons({ group, modalities }: ModelModalityIconsProps) {
  const { t } = useTranslation('aiAssistantCatalog')

  return (
    <TooltipProvider>
      <ul className="flex h-full items-center gap-1.5">
        {modalities.map((modality) => {
          const Icon = MODALITY_ICONS[modality]
          const label = t(`${group}.${modality}`)

          return (
            <Tooltip key={modality}>
              <TooltipTrigger asChild>
                <li>
                  <Icon aria-hidden="true" className="size-3.5" />
                  <span className="sr-only">{label}</span>
                </li>
              </TooltipTrigger>
              <TooltipContent>{label}</TooltipContent>
            </Tooltip>
          )
        })}
      </ul>
    </TooltipProvider>
  )
}

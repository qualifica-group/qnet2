import { Card } from '@/components/ui/card'
import { useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'
import { InstructionSectionsEditor } from '@/features/ai-assistant-settings/instruction-sections-editor'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'

/** The instructions of the assistant, one text box per section, saved and restored through the section API. */
export const InstructionsSection: SectionComponent<'instructions'> = ({ data }) => {
  const update = useUpdateAiAssistantSettingsSection('instructions')

  return (
    <Card className="gap-2 p-3">
      <InstructionSectionsEditor
        key={JSON.stringify(data.instruction_sections)}
        sections={data.instruction_sections}
        maxChars={data.instructions_max_chars}
        onSave={async (patch) => {
          await update.mutateAsync(patch)
        }}
      />
    </Card>
  )
}

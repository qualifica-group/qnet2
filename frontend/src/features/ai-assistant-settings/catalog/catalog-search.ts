import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

export function modelsOfFamily(models: ModelDescriptor[], family: string): ModelDescriptor[] {
  return models.filter((model) => model.family === family)
}

/** Every word of the search must appear in family, name or id: the name alone no longer carries the family. */
export function filterModels(models: ModelDescriptor[], search: string): ModelDescriptor[] {
  const words = search.toLowerCase().split(/\s+/).filter(Boolean)

  return words.length === 0
    ? models
    : models.filter((model) => {
        const haystack = `${model.family} ${model.name} ${model.id}`.toLowerCase()
        return words.every((word) => haystack.includes(word))
      })
}

/** Translations of the "model" section of the settings page (English, namespace `aiAssistantSettings`). */
export const modelSection = {
  model: {
    title: 'Model',
    description: 'Choose the main model: first a family, then a model. Only models with tool calling and text output are listed; prices are dollars per million tokens.',
    validation: {
      required: 'Choose a model.',
    },
  },
  providers: {
    title: 'Providers without data retention',
    description: 'Providers of the chosen model that keep no prompts. Speed and latency appear when OpenRouter publishes them.',
    loadError: 'The providers could not be loaded.',
    empty: 'No provider without data retention is available for this model.',
    provider: 'Provider',
    uptime: 'Availability',
    throughput: 'Speed',
    latency: 'Latency',
    input: 'Input',
    output: 'Output',
    cacheRead: 'Cache read',
    throughputUnit: '{{value}} tokens/s',
    latencyUnit: '{{value}} ms',
    notAvailable: '-',
  },
}

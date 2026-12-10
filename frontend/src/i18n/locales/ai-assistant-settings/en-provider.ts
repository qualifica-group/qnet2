/** Translations of the "provider" section of the settings page (English, namespace `aiAssistantSettings`); `providerGrid` is the text of `ProviderGrid`. */
export const providerSection = {
  provider: {
    title: 'Preferred provider',
    description: 'The provider OpenRouter tries first for the main model. By default each request goes to the fastest one at the moment.',
    loading: 'Loading the providers...',
    loadError: 'The providers could not be loaded.',
    otherService: 'Provider choice is available only with OpenRouter.',
  },
  providerGrid: {
    fastest: 'Fastest at the moment',
    fastestHint: 'Each request goes to the provider with the most tokens per second at that moment.',
    pickHint: 'Click a provider to fix it as preferred. The others take over if it is unavailable.',
    empty: 'No provider serves this model with the data collection criteria set.',
    speed: {
      no_key: 'Latency and tokens per second appear only when an OpenRouter key is saved.',
      unavailable: 'OpenRouter did not send latency and tokens per second right now.',
    },
    columns: {
      provider: 'Provider',
      latency: 'Latency p50',
      throughput: 'Tokens/s p50',
      uptime: 'Availability',
      quantization: 'Quantization',
      input: 'Input',
      output: 'Output',
      cacheRead: 'Cache read',
    },
    latencyUnit: '{{value}} ms',
    throughputUnit: '{{value}} tok/s',
    notAvailable: '-',
  },
}

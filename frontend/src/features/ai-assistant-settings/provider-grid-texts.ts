/** Texts of `ProviderGrid` (namespace `aiAssistantProviderGrid`). Registered in the translation system in phase B. */
export const providerGridNamespace = 'aiAssistantProviderGrid'

export const providerGridTexts = {
  en: {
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
  it: {
    fastest: 'Il più veloce al momento',
    fastestHint: 'Ogni richiesta va al fornitore con più token al secondo in quel momento.',
    pickHint: 'Fai clic su un fornitore per fissarlo come preferito. Gli altri subentrano se non è disponibile.',
    empty: 'Nessun fornitore serve questo modello con i criteri sulla raccolta dei dati impostati.',
    speed: {
      no_key: 'Latenza e token al secondo compaiono solo con una chiave OpenRouter salvata.',
      unavailable: 'OpenRouter non ha inviato latenza e token al secondo in questo momento.',
    },
    columns: {
      provider: 'Fornitore',
      latency: 'Latenza p50',
      throughput: 'Token/s p50',
      uptime: 'Disponibilità',
      quantization: 'Quantizzazione',
      input: 'Ingresso',
      output: 'Uscita',
      cacheRead: 'Lettura cache',
    },
    latencyUnit: '{{value}} ms',
    throughputUnit: '{{value}} tok/s',
    notAvailable: '-',
  },
}

/** Texts of `ProviderGrid` (namespace `aiAssistantProviderGrid`). Registered in `i18n/index.ts`. */
export const providerGridNamespace = 'aiAssistantProviderGrid'

export const providerGridTexts = {
  en: {
    fastest: 'Fastest at the moment',
    fastestHint: 'Each request goes to the provider with the most tokens per second at that moment.',
    pickHint: 'Tick the providers to try, in this order. The other providers take over if none is available, then the reserve models.',
    choose: 'Choose {{name}}',
    dragHandle: 'Move provider',
    remove: 'Remove {{name}} from the list',
    notice: {
      notAllowed: 'Not allowed by the data rules',
      unverifiable: 'Data policy cannot be verified: it may be excluded',
      gone: 'No longer available for this model',
    },
    empty: 'No provider serves this model with the data collection criteria set.',
    speed: {
      no_key: 'Latency and tokens per second appear only when an OpenRouter key is saved.',
      unavailable: 'OpenRouter did not send latency and tokens per second right now.',
    },
    columns: {
      chosen: 'Chosen',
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
    pickHint: 'Spunta i fornitori da provare, in questo ordine. Se nessuno è disponibile subentrano gli altri fornitori, poi i modelli di riserva.',
    choose: 'Scegli {{name}}',
    dragHandle: 'Sposta il fornitore',
    remove: 'Togli {{name}} dall\'elenco',
    notice: {
      notAllowed: 'Non ammesso dalle regole sui dati',
      unverifiable: 'Politica sui dati non verificabile: potrebbe essere escluso',
      gone: 'Non più disponibile per questo modello',
    },
    empty: 'Nessun fornitore serve questo modello con i criteri sulla raccolta dei dati impostati.',
    speed: {
      no_key: 'Latenza e token al secondo compaiono solo con una chiave OpenRouter salvata.',
      unavailable: 'OpenRouter non ha inviato latenza e token al secondo in questo momento.',
    },
    columns: {
      chosen: 'Scelto',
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

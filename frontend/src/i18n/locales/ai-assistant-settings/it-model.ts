/** Translations of the "model" section of the settings page (Italian, namespace `aiAssistantSettings`). */
export const modelSection = {
  model: {
    title: 'Modello',
    description: 'Scegli il modello principale: prima una famiglia, poi un modello. Sono elencati solo i modelli con chiamata di strumenti e uscita testo; i prezzi sono in dollari per milione di token.',
    validation: {
      required: 'Scegli un modello.',
    },
  },
  providers: {
    title: 'Fornitori senza conservazione dei dati',
    description: 'Fornitori del modello scelto che non conservano i prompt. Velocità e latenza compaiono quando OpenRouter le pubblica.',
    loadError: 'Non è stato possibile caricare i fornitori.',
    empty: 'Nessun fornitore senza conservazione dei dati è disponibile per questo modello.',
    provider: 'Fornitore',
    uptime: 'Disponibilità',
    throughput: 'Velocità',
    latency: 'Latenza',
    input: 'Ingresso',
    output: 'Uscita',
    cacheRead: 'Lettura da cache',
    throughputUnit: '{{value}} token/s',
    latencyUnit: '{{value}} ms',
    notAvailable: '-',
  },
}

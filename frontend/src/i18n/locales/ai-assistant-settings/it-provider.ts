/** Translations of the "provider" section of the settings page (Italian, namespace `aiAssistantSettings`); `providerGrid` is the text of `ProviderGrid`. */
export const providerSection = {
  provider: {
    title: 'Fornitore preferito',
    description: 'Il fornitore che OpenRouter prova per primo per il modello principale. Per impostazione predefinita ogni richiesta va al più veloce in quel momento.',
    loading: 'Caricamento dei fornitori...',
    loadError: 'Non è stato possibile caricare i fornitori.',
    otherService: 'La scelta del fornitore è disponibile solo con OpenRouter.',
  },
  providerGrid: {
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

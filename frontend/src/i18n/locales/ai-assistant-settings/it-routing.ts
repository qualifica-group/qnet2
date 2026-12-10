/** Translations of the "routing" section of the settings page (Italian, namespace `aiAssistantSettings`). */
export const routingSection = {
  routing: {
    title: 'Instradamento',
    description: 'Come OpenRouter sceglie il fornitore per ogni richiesta.',
    zdr: 'Solo conservazione zero dei dati',
    zdrHint: 'Le richieste arrivano solo a fornitori che non conservano i prompt.',
    dataCollection: 'Raccolta dei dati',
    dataCollectionOptions: {
      deny: 'Non consentire',
      allow: 'Consenti',
    },
    requireParameters: 'Richiedi il supporto degli strumenti',
    requireParametersHint: 'Esclude i fornitori che ignorano un parametro della richiesta, come gli strumenti.',
    sort: 'Ordina i fornitori per',
    sortOptions: {
      throughput: 'Velocità',
      price: 'Prezzo',
      latency: 'Latenza',
    },
  },
}

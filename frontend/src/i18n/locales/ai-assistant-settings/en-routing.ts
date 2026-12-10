/** Translations of the "routing" section of the settings page (English, namespace `aiAssistantSettings`). */
export const routingSection = {
  routing: {
    title: 'Routing',
    description: 'How OpenRouter picks the provider for each request.',
    zdr: 'Zero data retention only',
    zdrHint: 'Requests reach only providers that keep no prompts.',
    dataCollection: 'Data collection',
    dataCollectionOptions: {
      deny: 'Do not allow',
      allow: 'Allow',
    },
    requireParameters: 'Require tool support',
    requireParametersHint: 'Skips providers that ignore a parameter of the request, such as tools.',
    sort: 'Order providers by',
    sortOptions: {
      throughput: 'Speed',
      price: 'Price',
      latency: 'Latency',
    },
  },
}
